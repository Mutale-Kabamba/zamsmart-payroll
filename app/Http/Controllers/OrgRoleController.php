<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CompanyMembership;
use App\Models\OrgRole;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Settings → Roles & Permissions:
 * Every organization can inspect its 5 built-in roles and clone/customize org-specific roles
 * (available on ALL plans).
 */
class OrgRoleController extends Controller
{
    public function index(): View
    {
        $company = Tenant::company();
        $roles = OrgRole::ensureDefaultsFor($company);
        $permissionGroups = OrgRole::PERMISSION_GROUPS;

        $memberCounts = CompanyMembership::query()
            ->where('company_profile_id', $company->id)
            ->whereNull('deactivated_at')
            ->whereNotNull('org_role_id')
            ->selectRaw('org_role_id, COUNT(*) as total')
            ->groupBy('org_role_id')
            ->pluck('total', 'org_role_id')
            ->all();

        return view('admin.settings.roles', compact('roles', 'permissionGroups', 'memberCounts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $company = Tenant::company();
        $validKeys = OrgRole::allPermissionKeys();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'in:'.implode(',', $validKeys)],
        ]);

        $role = OrgRole::create([
            'company_profile_id' => $company->id,
            'name' => trim($data['name']),
            'slug' => OrgRole::makeUniqueSlug($company->id, $data['name']),
            'description' => $data['description'] ?? null,
            'permissions' => array_values(array_unique($data['permissions'] ?? [])),
            'is_system' => false,
        ]);

        ActivityLog::record('settings', "Created custom role \"{$role->name}\"", route('settings.roles.index'));

        return back()->with('success', "Created custom role \"{$role->name}\". You can now assign it in Team & Access and in your Approval Matrix.");
    }

    public function update(Request $request, OrgRole $orgRole): RedirectResponse
    {
        $company = Tenant::company();
        abort_unless((int) $orgRole->company_profile_id === (int) $company->id, 404);
        abort_if($orgRole->is_system && $orgRole->slug === 'admin', 422, 'The Admin role always keeps full access.');

        $validKeys = OrgRole::allPermissionKeys();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'in:'.implode(',', $validKeys)],
        ]);

        $orgRole->update([
            'name' => $orgRole->is_system ? $orgRole->name : trim($data['name']),
            'description' => $data['description'] ?? $orgRole->description,
            'permissions' => array_values(array_unique($data['permissions'] ?? [])),
        ]);

        ActivityLog::record('settings', "Updated role permissions for \"{$orgRole->name}\"", route('settings.roles.index'));

        return back()->with('success', "Updated permissions for \"{$orgRole->name}\".");
    }

    public function cloneRole(Request $request, OrgRole $orgRole): RedirectResponse
    {
        $company = Tenant::company();
        abort_unless((int) $orgRole->company_profile_id === (int) $company->id, 404);

        $newName = trim((string) ($request->input('name') ?: $orgRole->name.' (Custom)'));
        $perms = in_array('*', $orgRole->permissions ?? [], true)
            ? OrgRole::allPermissionKeys()
            : ($orgRole->permissions ?? []);

        $clone = OrgRole::create([
            'company_profile_id' => $company->id,
            'name' => $newName,
            'slug' => OrgRole::makeUniqueSlug($company->id, $newName),
            'description' => $orgRole->description,
            'permissions' => array_values(array_unique($perms)),
            'is_system' => false,
        ]);

        ActivityLog::record('settings', "Cloned role \"{$orgRole->name}\" to \"{$clone->name}\"", route('settings.roles.index'));

        return back()->with('success', "Cloned \"{$orgRole->name}\" as \"{$clone->name}\". Adjust its permissions below.");
    }

    public function destroy(OrgRole $orgRole): RedirectResponse
    {
        $company = Tenant::company();
        abort_unless((int) $orgRole->company_profile_id === (int) $company->id, 404);
        abort_if($orgRole->is_system, 422, 'Built-in roles cannot be deleted.');

        $assigned = CompanyMembership::query()
            ->where('company_profile_id', $company->id)
            ->where('org_role_id', $orgRole->id)
            ->exists();

        if ($assigned) {
            return back()->withErrors(['role' => 'Reassign team members holding this role before deleting it.']);
        }

        $name = $orgRole->name;
        $orgRole->delete();

        ActivityLog::record('settings', "Deleted custom role \"{$name}\"", route('settings.roles.index'));

        return back()->with('success', "Deleted custom role \"{$name}\".");
    }
}
