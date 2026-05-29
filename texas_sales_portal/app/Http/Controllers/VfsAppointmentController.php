<?php

namespace App\Http\Controllers;

use App\Services\VfsAppointmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class VfsAppointmentController extends Controller
{
    public function __construct(
        protected VfsAppointmentService $vfsService
    ) {}

    /**
     * Display a paginated listing of the authenticated user's VFS appointments.
     */
    public function index(Request $request)
    {
        $search       = $request->get('search');
        $appointments = $this->vfsService->listForUser(auth()->id(), $search);

        return view('vfs-appointments.index', compact('appointments', 'search'));
    }

    /**
     * Show the form for creating a new VFS appointment.
     */
    public function create()
    {
        $data = $this->vfsService->getCreateFormData(auth()->id());

        return view('vfs-appointments.create', $data);
    }

    /**
     * Validate and store a new VFS appointment.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'client_type'           => 'required|in:customer,agent',
            'head_id'               => 'required_if:client_type,customer|nullable|exists:heads,id',
            'agent'                 => 'required_if:client_type,agent|nullable|string|max:255',
            'prefix'                => 'required|in:Mr,Mrs,Ms,Dr',
            'name'                  => 'required|string|max:255',
            'is_inhouse'            => 'required|boolean',
            'supplier_id'           => 'required_if:is_inhouse,0|nullable|integer',
            'expected_supplier_cost'=> 'required_if:is_inhouse,0|nullable|numeric|min:0',
            'country'               => 'required|string|max:255',
            'visa_type'             => 'required|in:business,family,work,other',
            'appointment_date'      => 'nullable|date',
            'appointment_time'      => 'nullable',
            'description'           => 'nullable|string',
            'amount'                => 'required|numeric|min:0|regex:/^\d+(\.\d{1,3})?$/',
            'payment_mode'          => 'required|in:cash,online,credit,wallet',
            'bank_id'               => 'required_if:payment_mode,online|nullable|integer',
            'payment_proof'         => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Please fix the validation errors.');
        }

        try {
            $appointment = $this->vfsService->createAppointment(
                auth()->id(),
                $request->except('payment_proof'),
                $request->file('payment_proof')
            );

            return redirect()->route('vfsappointments')
                ->with('success', 'VFS Appointment created successfully with ID: ' . $appointment->vfs_id);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'The selected customer does not belong to your account.');

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error creating VFS appointment: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified VFS appointment (ownership-checked).
     */
    public function show($id)
    {
        $appointment = $this->vfsService->findForUser($id, auth()->id());
 
        $supplierName = '-';
        $totalExpectedSupplierCost = 0;
        if (!$appointment->is_inhouse) {
            if ($appointment->supplier_id) {
                $supplierName = app(\App\Services\AccountsApiService::class)->getSupplierName($appointment->supplier_id, 'vfs_appointments');
            }
            $totalExpectedSupplierCost = $appointment->expected_supplier_cost;
        }
 
        return view('vfs-appointments.show', compact('appointment', 'supplierName', 'totalExpectedSupplierCost'));
    }
}
