<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AccountsApiService
{
    protected $baseUrl;
    protected $apiKey;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.accounts_api.base_url'), '/');
        $this->apiKey = config('services.accounts_api.key');
    }

    /**
     * Get list of suppliers from external API
     *
     * @param string|null $category Optional category slug to filter suppliers
     * @return array
     */
    public function getSuppliers($category = null)
    {
        try {
            $url = $this->baseUrl . '/suppliers';
            $queryParams = [];

            if ($category) {
                $queryParams['category'] = $category;
            }

            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->get($url, $queryParams);

            if ($response->successful() && isset($response['data'])) {
                return $response['data'];
            }

            Log::error('Failed to fetch suppliers: ' . $response->body());
            return [];
        } catch (\Exception $e) {
            Log::error('Error fetching suppliers: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get a supplier name by its ID
     *
     * @param int|null $id
     * @param string|null $category
     * @return string
     */
    public function getSupplierName($id, $category = null)
    {
        if (!$id) return '-';
        
        $suppliers = $this->getSuppliers($category);
        foreach ($suppliers as $supplier) {
            if ($supplier['id'] == $id) {
                return $supplier['name'] ?? '-';
            }
        }
        
        return '-';
    }

    /**
     * Get a single supplier by ID from the Accounts Portal API
     *
     * @param int $id
     * @return array|null
     */
    public function getSupplierById($id): ?array
    {
        if (empty($id)) return null;

        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Accept'    => 'application/json',
            ])->get($this->baseUrl . '/suppliers/' . $id);

            if ($response->successful() && isset($response['data'])) {
                return $response['data'];
            }

            Log::warning('getSupplierById(' . $id . '): not found or API error. Body: ' . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error('Error fetching supplier by ID: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get list of agents from external API
     *
     * @param int|null $salesmanId Optional salesman ID to filter agents
     * @param bool $includeSalesman Whether to include salesman details
     * @return array
     */
    public function getAgents($salesmanId = null, $includeSalesman = false)
    {
        try {
            $url = $this->baseUrl . '/agents';
            
            // Build query parameters
            $queryParams = [];
            if ($salesmanId) {
                $queryParams['salesman_id'] = $salesmanId;
            }
            if ($includeSalesman) {
                $queryParams['include_salesman'] = 'true';
            }
            
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->get($url, $queryParams);

            if ($response->successful() && isset($response['data'])) {
                $agents = $response['data'];
                // Normalize agents to ensure 'name' field exists
                return array_map(function($agent) {
                    if (!isset($agent['name'])) {
                         if (isset($agent['full_name'])) {
                             $agent['name'] = $agent['full_name'];
                         } else {
                             $agent['name'] = trim(($agent['first_name'] ?? '') . ' ' . ($agent['last_name'] ?? ''));
                         }
                    }
                    return $agent;
                }, $agents);
            }

            Log::error('Failed to fetch agents: ' . $response->body());
            return [];
        } catch (\Exception $e) {
            Log::error('Error fetching agents: ' . $e->getMessage());
            return [];
        }
    }
    /**
     * Resolve an agent by ID.
     */
    public function getAgentById($id): ?array
    {
        if (empty($id)) return null;

        try {
            $response = Http::withHeaders([
                'X-API-KEY'    => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ])->get($this->baseUrl . '/agents/' . $id);

            if ($response->successful() && isset($response['data'])) {
                return $response['data'];
            }

            // Fallback: search in agents list
            $agents = $this->getAgents();
            foreach ($agents as $agent) {
                if ($agent['id'] == $id) {
                    return $agent;
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Error in getAgentById: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Resolve an agent by full name. Returns the agent data array or null.
     */
    public function getAgentByName(string $name): ?array
    {
        try {
            $response = Http::withHeaders([
                'X-API-KEY'    => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ])->get($this->baseUrl . '/agents/lookup', ['name' => $name]);

            if ($response->successful() && isset($response['data'])) {
                return $response['data'];
            }

            Log::warning("getAgentByName({$name}): not found or API error. Body: " . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error('Error in getAgentByName: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update agent balance in external API
     *
     * @param int $agentId
     * @param float $amount Amount to add (positive) or subtract (negative)
     * @return bool
     */
    public function updateAgentBalance($agentId, $amount)
    {
        try {
            $url = $this->baseUrl . '/agents/' . $agentId . '/balance';
            
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post($url, [
                'amount' => $amount,
                'description' => 'Balance update from Sales Portal'
            ]);

            if ($response->successful()) {
                Log::info("Successfully updated balance for agent {$agentId} by {$amount}");
                return true;
            }

            Log::error("Failed to update agent balance: " . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error("Error updating agent balance: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update agent wallet in external API
     *
     * @param int $agentId
     * @param float $amount Amount to add (positive) or subtract (negative)
     * @return bool
     */
    public function updateAgentWallet($agentId, $amount)
    {
        try {
            $url = $this->baseUrl . '/agents/' . $agentId . '/wallet';
            
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post($url, [
                'amount' => $amount,
                'description' => 'Wallet update from Sales Portal'
            ]);

            if ($response->successful()) {
                Log::info("Successfully updated wallet for agent {$agentId} by {$amount}");
                return true;
            }

            Log::error("Failed to update agent wallet: " . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error("Error updating agent wallet: " . $e->getMessage());
            return false;
        }
    }
    /**
     * Get a bank name by its ID
     *
     * @param int|null $id
     * @return string
     */
    public function getBankName($id)
    {
        if (!$id) return 'N/A';
        
        $banks = $this->getBanks();
        foreach ($banks as $bank) {
            if ($bank['id'] == $id) {
                return $bank['bank_name'] ?? 'N/A';
            }
        }
        
        return 'N/A';
    }

    /**
     * Get list of banks from external API
     *
     * @return array
     */
    public function getBanks()
    {
        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/banks'); // Assumed endpoint

            if ($response->successful() && isset($response['data'])) {
                return $response['data'];
            }

            Log::error('Failed to fetch banks: ' . $response->body());
            return [];
        } catch (\Exception $e) {
            Log::error('Error fetching banks: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get list of accounts from external API
     *
     * @return array
     */
    public function getAccounts()
    {
        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/accounts'); // Assumed endpoint

            if ($response->successful() && isset($response['data'])) {
                return $response['data'];
            }

            Log::error('Failed to fetch accounts: ' . $response->body());
            return [];
        } catch (\Exception $e) {
            Log::error('Error fetching accounts: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Store a deposit in external API
     *
     * @param array $data
     * @return array ['success' => bool, 'message' => string]
     */
    public function storeDeposit($data)
    {
        try {
            // Transform data to match Accounts Portal API expectations
            $payload = [
                'amount' => $data['amount'],
                'description' => $data['narration'] ?? 'Deposit from Sales Portal',
                // 'user_id' is optional for API deposits (defaults to System User)
                'date' => $data['date'],
                'salesman_name' => $data['salesman_name'] ?? null,
            ];

            // Determine correct endpoint based on type
            $endpoint = ($data['type'] === 'bank') 
                ? "/banks/{$data['id']}/deposit" 
                : "/accounts/{$data['id']}/deposit";
            
            $request = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Accept' => 'application/json',
            ]);

            // Attach payment proof if provided
            if (isset($data['payment_proof']) && $data['payment_proof'] instanceof \Illuminate\Http\UploadedFile) {
                $request->attach(
                    'payment_proof',
                    file_get_contents($data['payment_proof']->getRealPath()),
                    $data['payment_proof']->getClientOriginalName()
                );
            }

            $response = $request->post($this->baseUrl . $endpoint, $payload);

            if ($response->successful()) {
                return ['success' => true, 'message' => 'Deposit submitted successfully'];
            }

            Log::error("Failed to store deposit to {$endpoint}: " . $response->body());
            $errorMessage = $response->json('message') ?? $response->body();
            if ($response->status() === 422 && $response->json('errors')) {
                 $errorMessage .= ' - ' . implode(', ', array_map(function($a) { return implode(' ', $a); }, $response->json('errors')));
            }
            return ['success' => false, 'message' => 'Failed to store deposit: ' . $errorMessage];
        } catch (\Exception $e) {
            Log::error('Error storing deposit: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Attempt to sync local user with remote user via email
     * 
     * @param \App\Models\User $user
     * @return bool
     */
    private function attemptToSyncRemoteId($user)
    {
        try {
            Log::info("Attempting to sync remote ID for user: {$user->email}");
            
            // Fetch all agents/users from remote
            $agents = $this->getAgents(null, true);
            
            foreach ($agents as $agent) {
                // Check for email match (using 'email_id' as seen in debug output, or 'email')
                $remoteEmail = $agent['email_id'] ?? $agent['email'] ?? '';
                
                if (strtolower(trim($remoteEmail)) === strtolower(trim($user->email))) {
                    $user->remote_id = $agent['id'];
                    $user->save();
                    
                    Log::info("Successfully synced remote ID for user {$user->email} -> ID {$agent['id']}");
                    return true;
                }
            }
            
            Log::warning("Could not find remote user match for email: {$user->email}");
            return false;
        } catch (\Exception $e) {
            Log::error("Error syncing remote ID: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get payroll records for a specific staff member from the Accounts Portal.
     *
     * @param int $staffId  The Sales Portal user ID (staff_id in StaffPayrollRecord)
     * @return array  ['records' => [...], 'salary_balance' => float, 'outstanding_advance' => float]
     */
    public function getStaffPayroll(int $staffId): array
    {
        try {
            $response = Http::withHeaders([
                'X-API-KEY'    => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ])->timeout(10)->get($this->baseUrl . '/staff/' . $staffId . '/payroll');

            if ($response->successful() && isset($response['data'])) {
                return $response['data'];
            }

            Log::error('Failed to fetch staff payroll: ' . $response->body());
            return ['records' => [], 'salary_balance' => 0, 'outstanding_advance' => 0];
        } catch (\Exception $e) {
            Log::error('Error fetching staff payroll: ' . $e->getMessage());
            return ['records' => [], 'salary_balance' => 0, 'outstanding_advance' => 0];
        }
    }
}
