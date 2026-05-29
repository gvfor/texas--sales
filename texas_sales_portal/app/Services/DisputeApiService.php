<?php

namespace App\Services;

use App\Models\Dispute;
use App\Models\Head;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DisputeApiService
{
    protected HeadLedgerService $ledgerService;

    public function __construct(HeadLedgerService $ledgerService)
    {
        $this->ledgerService = $ledgerService;
    }

    /**
     * Map of model class basename → human-readable label.
     */
    private static array $serviceTypeMap = [
        'SalesVisaApplication' => 'Visa Application',
        'FlightBooking'        => 'Flight Booking',
        'HolidayPackage'       => 'Holiday Package',
        'VfsAppointment'       => 'VFS Appointment',
        'HotelBooking'         => 'Hotel Booking',
        'Transportation'       => 'Transportation',
        'OtherService'         => 'Other Service',
    ];

    /**
     * Map of model class basename → API route slug.
     */
    private static array $serviceRouteMap = [
        'SalesVisaApplication' => 'visa-applications',
        'FlightBooking'        => 'flight-tickets',
        'HolidayPackage'       => 'holiday-packages',
        'VfsAppointment'       => 'vfs-appointments',
        'HotelBooking'         => 'hotel-bookings',
        'Transportation'       => 'transportations',
        'OtherService'         => 'other-services',
    ];

    /**
     * Paginated list of disputes with optional status/search filters.
     */
    public function listDisputes(array $filters, int $perPage = 20)
    {
        $query = Dispute::with(['user', 'head'])->latest();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $disputes = $query->paginate($perPage);

        $disputes->getCollection()->transform(fn($d) => $this->formatDispute($d));

        return $disputes;
    }

    /**
     * Find a single dispute with its related disputable model.
     */
    public function findDispute(int $id): Dispute
    {
        return Dispute::with(['user', 'disputable', 'head'])->findOrFail($id);
    }

    /**
     * Accept or reject a dispute.
     * If accepted and is_refund=true, fires a ledger credit to reduce the head's balance.
     *
     * @param  string $action  'accepted' | 'rejected'
     */
    public function resolveDispute(int $id, string $action, ?string $resolution, ?string $resolvedBy, ?float $approvedRefundAmount = null): Dispute
    {
        return DB::transaction(function () use ($id, $action, $resolution, $resolvedBy, $approvedRefundAmount) {
            $dispute = Dispute::with('head')->findOrFail($id);

            if (!$dispute->isOpen()) {
                throw new \RuntimeException('This dispute has already been resolved.');
            }

            $newStatus = $action === 'accepted' ? 'resolved' : 'rejected';

            $updateData = [
                'status'      => $newStatus,
                'resolution'  => $resolution,
                'resolved_by' => $resolvedBy,
                'resolved_at' => now(),
            ];

            // If accepted with a refund, validate and process ledger credit
            if ($action === 'accepted' && $dispute->is_refund) {
                $approved = $approvedRefundAmount ?? (float)$dispute->refund_amount;

                if ($approved > 0 && $dispute->head_id) {
                    $updateData['approved_refund_amount'] = $approved;

                    // Credit the head's ledger — reduces their outstanding balance (they owe us less)
                    $this->ledgerService->recordTransaction(
                        $dispute->head_id,
                        'Refund',
                        $dispute->id,
                        0,        // debit = 0 (not adding new debt)
                        $approved, // credit = refund amount (reduces what they owe)
                        'Refund Approved: ' . $dispute->subject,
                        null
                    );

                    $updateData['refund_processed'] = true;

                    Log::info("Dispute #{$id}: Refund of {$approved} credited to Head #{$dispute->head_id}");
                }
            }

            $dispute->update($updateData);

            return $dispute->fresh();
        });
    }

    /**
     * Format a Dispute model into a plain array suitable for API responses.
     */
    public function formatDispute(Dispute $dispute, bool $includeDisputable = false): array
    {
        $classBasename = class_basename($dispute->disputable_type);
        $serviceType   = self::$serviceTypeMap[$classBasename] ?? $classBasename;
        $serviceSlug   = self::$serviceRouteMap[$classBasename] ?? null;

        $result = [
            'id'                     => $dispute->id,
            'subject'                => $dispute->subject,
            'description'            => $dispute->description,
            'status'                 => $dispute->status,
            'resolution'             => $dispute->resolution,
            'resolved_by'            => $dispute->resolved_by,
            'resolved_at'            => $dispute->resolved_at,
            'is_refund'              => (bool)$dispute->is_refund,
            'refund_amount'          => $dispute->refund_amount,
            'approved_refund_amount' => $dispute->approved_refund_amount,
            'refund_processed'       => (bool)$dispute->refund_processed,
            'head_id'                => $dispute->head_id,
            'head'                   => $dispute->head ? [
                'id'   => $dispute->head->id,
                'name' => $dispute->head->name,
            ] : null,
            'service_type'           => $serviceType,
            'service_slug'           => $serviceSlug,
            'service_id'             => $dispute->disputable_id,
            'user'                   => $dispute->user ? [
                'id'    => $dispute->user->id,
                'name'  => $dispute->user->name,
                'email' => $dispute->user->email,
            ] : null,
            'created_at'             => $dispute->created_at,
            'updated_at'             => $dispute->updated_at,
        ];

        if ($includeDisputable && $dispute->disputable) {
            $result['service_details'] = $dispute->disputable->toArray();
        }

        return $result;
    }
}
