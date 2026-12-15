# Tenants: menu and management

With [atwx/silverstripe-tenancy](https://github.com/atwx/silverstripe-tenancy)
installed, the kit brings a tenant menu for the top left of the sidebar and a
page to create and manage tenants — like the playspaces in friendlyplay.

## The menu

```yaml
Atwx\SilverstripeFrontdeskKit\View\FrontdeskShell:
  tenant_switch: true
```

The [app shell](app-shell.md) then shows the app's mark and, next to it, the
product's name (`app_name`, in `product_color`) above the current tenant; the
whole area opens the menu. It lists the active tenants the member belongs to
(all for platform staff: `ADMIN` or `TENANCY_ACCESS_ALL`), from two tenants on
or for those who may create tenants. The phone header names the tenant.

- A tenant with its own domain opens there (the host decides the tenant).
- One without is chosen for the session at `mandant/<ID>`
  (`TenantSwitchController`), then the start page. That works on hosts that
  are no tenant's domain, where the session is asked (`SessionStrategy` in
  `TenantResolver.strategies`). On a tenant's domain the link leads to the
  main site: `Tenancy\TenantSwitch.main_url`, default `SS_BASE_URL`.
- Like a link to a domain, switching needs no security token (it would not
  hold on another host); only who may access the tenant gets there.

Without the app shell, `Tenancy\TenantSwitch::forMember()` gives the list for
an app's own `FrontdeskSidebarSwitcher`.

## Creating and managing

An app with a management page of its own (e.g. a platform area with domains
and members) points the menu there; its links then show for whoever may view
that page:

```yaml
Atwx\SilverstripeFrontdeskKit\View\FrontdeskShell:
  tenant_manage_controller: 'App\Controllers\Platform\TenantManageController'
```

Otherwise:

"New tenant" and "Manage tenants" in the menu lead to `mandanten`
(`TenantManageController`), for platform staff and owners of a tenant
(`TenantSwitch::canCreate()`). Owners see and rename the tenants they own,
platform staff all (and may switch one off). A new tenant needs no domain; its
creator becomes its owner and works in it right away.

Which roles count as "owner" here is configurable, e.g. for apps where an
administrator creates tenants and owners only run them:

```yaml
Atwx\SilverstripeFrontdeskKit\Tenancy\TenantSwitch:
  create_roles: [admin]    # may create tenants and manage those where they have the role (none set: [owner])
  creator_role: admin      # the creator's role in a new tenant (default: owner)
```

A tenant is deleted from the "⋯" menu of its page, by whoever manages it (platform staff, its
owners), after typing its name. `TenantEraser` deletes everything that belongs to it: the records of
every class with the `TenantScopedExtension` or the kit's `TenantSavedSettingsExtension` (each as a record of its own, so what it cascades to
goes too), then the tenant with its memberships and domains. The default tenant cannot be deleted.
An app that keeps more per tenant, outside of the scoped classes, hooks `onBeforeDelete` of `Tenant`.

## Saved views, reports and exports

With tenancy installed, saved list views and reports (`SavedListView`), saved
exports (`SavedExport`) and imported reports (`ReportImport`) get the
`TenantSavedSettingsExtension`: they stay in the tenant they were saved in, so
a view shared with "everyone" is shared with the members of that tenant only.
On a host without a current tenant they are saved without one, and only those
are shown there. Settings saved before (no tenant) are shown in a tenant only
to their owner and move into that tenant when the owner saves them again.
The report import (`ReportImporter`) runs without a tenant; its reports are
shown on hosts without a current tenant only.
