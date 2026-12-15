<?php

namespace Atwx\SilverstripeFrontdeskKit\Tenancy;

use Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController;
use Atwx\SilverstripeFrontdeskKit\Table\ActionException;
use Atwx\SilverstripeFrontdeskKit\Table\ColumnCollection;
use Atwx\SilverstripeFrontdeskKit\Table\RecordAction;
use Atwx\SilverstripeFrontdeskKit\Table\RowAction;
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskToast;
use Atwx\Tenancy\Model\Tenant;
use Atwx\Tenancy\Model\TenantDomain;
use Atwx\Tenancy\Model\TenantMembership;
use Atwx\Tenancy\Resolver\SessionStrategy;
use Atwx\Tenancy\TenantScope;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\EmailField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextField;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Member;
use SilverStripe\Security\Security;

/**
 * Managing tenants ("Mandanten verwalten" in the tenant menu at the top left,
 * docs/tenants.md): a new tenant needs no domain, it is opened for the
 * session (TenantSwitch). Whoever creates one becomes its owner and works in
 * it right away.
 *
 * Platform staff see and change all tenants; owners those they own and may
 * create new ones (TenantSwitch::canCreate()). A tenant is deleted from the "⋯" menu of its page,
 * after typing its name; TenantEraser deletes what belongs to it, so no record is left without a tenant.
 */
class TenantManageController extends FrontdeskController
{
    private static $managed_model = Tenant::class;

    private static $url_segment = 'mandanten';

    private static $title = 'Mandanten';

    // Tenant's own canEdit()/canCreate() are for platform staff only; who may
    // here is decided by this controller and its base list.
    private static $check_record_permissions = false;

    // Methods overridden here have to be allowed here again.
    private static $allowed_actions = [
        'add' => '->canEdit',
        'delete' => '->canEdit',
    ];

    public function Title(): string
    {
        return _t(self::class . '.TITLE', 'Tenants');
    }

    public function canView($member = null): bool
    {
        // Found by everything that collects FrontdeskController subclasses
        // (reports, search, permissions), also without atwx/silverstripe-tenancy.
        if (!class_exists(Tenant::class)) {
            return false;
        }
        $member = $member ?: Security::getCurrentUser();
        return $member instanceof Member && TenantSwitch::canCreate($member);
    }

    public function canEdit($member = null): bool
    {
        return $this->canView($member);
    }

    /**
     * The kit says "Neues {name}"; German needs "Neuer Mandant".
     */
    public function add(HTTPRequest $request)
    {
        $result = parent::add($request);
        if (is_array($result)) {
            $result['Title'] = _t(self::class . '.NEW', 'New tenant');
        }
        return $result;
    }

    /**
     * All for platform staff, else those where the member has one of TenantSwitch.create_roles.
     */
    protected function getBaseList(): DataList
    {
        $member = Security::getCurrentUser();
        if (Tenant::isPlatformStaff($member)) {
            return Tenant::get();
        }
        $ids = TenantScope::withoutScope(fn () => TenantMembership::get()
            ->filter(['MemberID' => (int) $member?->ID, 'Role' => TenantSwitch::createRoles()])
            ->column('TenantID'));
        return Tenant::get()->filter('ID', $ids ?: [0]);
    }

    protected function defineColumns(): ColumnCollection
    {
        return ColumnCollection::create()
            ->make('Title', _t(self::class . '.NAME', 'Name'))->link('view/{ID}')->end()
            ->make('PrimaryDomain', _t(self::class . '.DOMAIN', 'Domain'))
                ->format(fn ($v, Tenant $t) => $t->PrimaryDomain() ?: '—')
                ->end()
            ->make('Active', _t(self::class . '.ACTIVE', 'Active'))->end();
    }

    /**
     * @return RowAction[]
     */
    protected function defineRowActions(DataObject $record): array
    {
        return array_values(array_filter(
            parent::defineRowActions($record),
            fn (RowAction $action) => !$action->isDeleteAction()
        ));
    }

    public function delete(HTTPRequest $request)
    {
        return $this->httpError(403);
    }

    /**
     * "Delete" in the "⋯" menu of a tenant: for whoever manages it (platform staff, its owners), after
     * typing its name. Deletes everything that belongs to the tenant (TenantEraser). Not the default
     * tenant, which serves hosts and tasks without one.
     *
     * @return RecordAction[]
     */
    protected function defineRecordActions(DataObject $record): array
    {
        if (!$record instanceof Tenant || $record->IsDefault || !$this->canEdit()) {
            return [];
        }
        return [
            RecordAction::create('delete', _t(self::class . '.DELETE', 'Delete tenant'))
                ->menu()
                ->description(_t(
                    self::class . '.DELETE_HELP',
                    'Deletes the tenant with everything in it: members, domains and all its data. This cannot be undone.'
                ))
                ->input(
                    'confirm',
                    _t(self::class . '.DELETE_CONFIRM', 'To confirm, type the name of the tenant: {name}', ['name' => $record->Title]),
                    'text',
                    null,
                    true
                )
                ->submitLabel(_t(self::class . '.DELETE_SUBMIT', 'Delete for good'))
                ->handle(function (DataObject $tenant, ?string $option, string $comment, array $values) {
                    if (!$tenant instanceof Tenant || trim((string) ($values['confirm'] ?? '')) !== trim((string) $tenant->Title)) {
                        throw new ActionException(_t(
                            self::class . '.DELETE_MISMATCH',
                            'The name does not match. Nothing was deleted.'
                        ));
                    }
                    $title = (string) $tenant->Title;
                    $id = (int) $tenant->ID;
                    TenantEraser::singleton()->erase($tenant);
                    // A session that worked in it works in no tenant now (the next one is chosen).
                    $request = $this->getRequest();
                    if ((int) $request->getSession()->get(SessionStrategy::SESSION_KEY) === $id) {
                        SessionStrategy::remember($request, null);
                    }
                    FrontdeskToast::add(_t(self::class . '.DELETED', '“{title}” was deleted.', ['title' => $title]));
                    return $this->redirect($this->Link());
                }),
        ];
    }

    protected function formFields(FieldList $fields): FieldList
    {
        $form = FieldList::create(
            TextField::create('Title', _t(self::class . '.NAME', 'Name')),
            EmailField::create('ContactEmail', _t(self::class . '.CONTACT', 'Contact address'))
        );
        if (Tenant::isPlatformStaff(Security::getCurrentUser())) {
            // Switching a tenant off locks everyone but platform staff out.
            $form->push(CheckboxField::create('Active', _t(self::class . '.ACTIVE', 'Active')));
        }
        return $form;
    }

    protected function afterWrite(DataObject $item, array $data): void
    {
        parent::afterWrite($item, $data);
        $member = Security::getCurrentUser();
        if (!empty($data['ID']) || !$item instanceof Tenant || !$member instanceof Member) {
            return;
        }
        // The new tenant: its creator gets TenantSwitch.creator_role and works in it from now on.
        TenantScope::withoutScope(fn () => TenantMembership::create([
            'TenantID' => $item->ID,
            'MemberID' => $member->ID,
            'Role' => TenantSwitch::creatorRole(),
        ])->write());
        SessionStrategy::remember($this->getRequest(), $item);
        // On a tenant's domain the host decides the tenant: switch in the menu (to the main site).
        $host = TenantDomain::normalise($this->getRequest()->getHost());
        $onDomain = $host !== '' && TenantScope::withoutScope(
            fn () => TenantDomain::get()->filter('Domain', $host)->exists()
        );
        FrontdeskToast::add($onDomain
            ? _t(
                self::class . '.CREATED_SWITCH',
                '“{title}” is ready: switch to it in the menu at the top left.',
                ['title' => $item->Title]
            )
            : _t(self::class . '.SWITCHED', 'You are working in “{title}” now.', ['title' => $item->Title]));
    }
}
