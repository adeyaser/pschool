<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Auth;
use App\Services\CmsService;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Pengelolaan CMS Landing Page Company Profile (Admin & Direktris).
 */
class CmsController extends BaseController
{
    public const TABS = [
        'hero'           => 'Home & Hero',
        'montessori'     => 'Montessori',
        'program'        => 'Program',
        'about'          => 'Tentang',
        'vision_mission' => 'Visi & Misi',
        'facility'       => 'Fasilitas',
        'gallery'        => 'Galeri',
        'teacher'        => 'Tim Pengajar',
        'contact'        => 'Kontak',
        'astra_style'    => 'Tema Astra',
    ];

    public function index(): string
    {
        $user = Auth::require();
        $tab  = (string) ($this->request->getGet('tab') ?: 'hero');
        if (! isset(self::TABS[$tab])) {
            $tab = 'hero';
        }

        $svc      = new CmsService();
        $landing  = $svc->getLandingData();
        $items    = isset(CmsService::ITEM_TYPES[$tab]) ? $svc->listItemsForCms($user, $tab) : [];
        $editId   = $this->request->getGet('edit_item');
        $editItem = is_string($editId) && $editId !== '' ? $svc->findItem($user, $editId) : null;

        return $this->page('manage/cms', [
            'pageTitle' => 'CMS Landing Page',
            'activeNav' => 'cms',
            'tabs'      => self::TABS,
            'activeTab' => $tab,
            'sections'  => $landing['sections'],
            'items'     => $items,
            'editItem'  => $editItem,
        ]);
    }

    public function saveSection(string $sectionKey): RedirectResponse
    {
        $tab = isset(self::TABS[$sectionKey]) ? $sectionKey : 'hero';
        try {
            $img = $this->request->getFile('image');
            (new CmsService())->saveSection(Auth::require(), $sectionKey, $this->request->getPost(), $img);

            return redirect()->to(site_url('cms?tab=' . urlencode($tab)))
                ->with('success', 'Konten seksi "' . self::TABS[$tab] . '" berhasil diperbarui.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function saveItem(?string $id = null): RedirectResponse
    {
        $type = (string) ($this->request->getPost('item_type') ?: 'program');
        $tab  = isset(self::TABS[$type]) ? $type : 'program';

        try {
            $img = $this->request->getFile('image');
            (new CmsService())->saveItem(Auth::require(), $this->request->getPost(), $id, $img);

            return redirect()->to(site_url('cms?tab=' . urlencode($tab)))
                ->with('success', $id !== null ? 'Konten berhasil diperbarui.' : 'Konten baru berhasil ditambahkan.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function deleteItem(string $id): RedirectResponse
    {
        try {
            $type = (new CmsService())->deleteItem(Auth::require(), $id);

            return redirect()->to(site_url('cms?tab=' . urlencode($type)))
                ->with('success', 'Item konten telah dihapus dari landing page.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
