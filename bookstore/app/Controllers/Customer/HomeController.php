<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Core\Controller;
use App\Models\Sach;

/** Trang chủ - dùng chung cho khách vãng lai và khách hàng đã đăng nhập. */
final class HomeController extends Controller
{
    public function index(): void
    {
        $tab = $_GET['tab'] ?? '';
        if (!is_string($tab) || !isset(Sach::TABS[$tab])) {
            $tab = 'pho-bien';
        }
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = (int) config('app.per_page', 8);

        $sach    = new Sach();
        $books   = $sach->layTheoTab($tab, $page, $perPage);
        $hasMore = $page * $perPage < $sach->demDangBan();

        $this->render('customer/home/index', [
            'pageTitle'   => 'Trang chủ',
            'currentPage' => 'home',
            'extraCss'    => ['customer/home.css'],
            'tabs'        => Sach::TABS,
            'tab'         => $tab,
            'page'        => $page,
            'books'       => $books,
            'hasMore'     => $hasMore,
            // TODO: lấy banner từ CSDL khi có chức năng quản lý khuyến mãi
            'banner'      => [
                'title'       => '[Tiêu đề khuyến mãi]',
                'description' => '[Mô tả ngắn về chương trình sách nổi bật]',
                'link'        => url('khuyen-mai'),
            ],
        ]);
    }
}
