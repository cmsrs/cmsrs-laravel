<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cmsrs\Api;

use App\Enums\Cmsrs\SortDirection;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Cmsrs\ConfigService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Validator;

class UserController extends Controller
{

    /**
     * Get a specific client by ID
     */
    public function getClient(Request $request, User $user): JsonResponse
    {
        $client = User::query()->where('role', User::$role_dict['client'])->where('id', $user->id)->first();
        if (empty($client)) {
            return response()->json(['error' => 'Client not found'], 404);
        }

        return response()->json(['success' => true, 'data' => $client->toArray()], 200);
    }

    public function getClientsPaginateAndSort(Request $request, string $column, string $direction): JsonResponse
    {
        $search = $request->input('search', null);
        if ($search) {
            $search = '%'.trim($search).'%';
        }

        $objUser = new User;

        if (! in_array($column, $objUser->columnsAllowedToSort)) {
            return response()->json([
                'success' => false,
                'error' => 'available columns to sort clients: '.implode(',', $objUser->columnsAllowedToSort),
            ], 404);
        }

        $directionEnum = SortDirection::tryFrom($direction);

        if (! $directionEnum) {
            return response()->json([
                'success' => false,
                'error' => 'available direction to sort: '.implode(',', SortDirection::values()),
            ], 404);
        }

        $paginationPerPage = ConfigService::getPagination();
        $clients = $objUser
            ->where('role', User::$role_dict['client'])
            ->when($search, function ($query) use ($search) {
                return $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', $search)
                        ->orWhere('email', 'like', $search);
                    // ->orWhere('created_at', 'like', $search) //todo - show only date without time and 'T' or 'Z'
                });
            })
            // ->where(function($query) use ($search) {
            //     if($search){
            //         $query->where('name', 'like', $search)
            //         ->orWhere('email', 'like', $search);
            //     }
            // })
            ->orderBy($column, $directionEnum->value)
            // ->simplePaginate($paginationPerPage)
            ->paginate($paginationPerPage);

        return response()->json(['success' => true, 'data' => $clients], 200);
    }

    public function createClient(Request $request): JsonResponse
    {
        $data = $request->only(
            'name',
            'email',
            'password',
            'password_confirmation'
        );
        /** @var Validator $validator */
        $validator = User::clientValidator($data);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => $validator->messages()], 200);
        }

        try {
            $user = User::createClient($data);
        } catch (\Exception $e) {
            Log::error('client add ex: '.$e->getMessage().' line: '.$e->getLine().'  file: '.$e->getFile());

            return response()->json(['success' => false, 'error' => 'Add client problem, details in the log file.'], 200);
        }

        return response()->json(['success' => true, 'data' => ['userId' => $user->id]]);
    }

    public function updateClient(Request $request, User $user): JsonResponse
    {

        if (User::$role_dict['admin'] == $user->role) {
            return response()->json(['success' => false, 'error' => 'update admin is prohibited'], 403);
        }

        $data = $request->only(
            'name',
            // 'email',
            'password',
            'password_confirmation'
        );

        $data['id'] = $user->id;
        $data['email'] = $user->email;

        /** @var Validator $validator */
        $validator = User::clientValidator($data);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => $validator->messages()], 200);
        }

        try {
            $user->update($data);
        } catch (\Exception $e) {
            Log::error('client update ex: '.$e->getMessage().' line: '.$e->getLine().'  file: '.$e->getFile());

            return response()->json(['success' => false, 'error' => 'Update client problem, details in the log file.'], 200);
        }

        return response()->json(['success' => true, 'data' => ['userId' => $user->id]]);
    }

    public function deleteClient(Request $request, User $user): JsonResponse
    {
        if (User::$role_dict['admin'] == $user->role) {
            return response()->json(['success' => false, 'error' => 'delete admin is prohibited'], 403);
        }

        try {
            $user->delete();
        } catch (\Exception $e) {
            Log::error('client delete ex: '.$e->getMessage().' line: '.$e->getLine().'  file: '.$e->getFile());

            return response()->json(['success' => false, 'error' => 'Delete client problem, details in the log file.'], 200);
        }

        return response()->json(['success' => true]);
    }
}
