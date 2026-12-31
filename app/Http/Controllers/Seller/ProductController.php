<?php

namespace App\Http\Controllers\Seller;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Concerns\HandlesApiMutations;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\HandlesApiAuthExpiry;
use App\Services\SellerProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    use HandlesApiAuthExpiry;
    use HandlesApiMutations;

    private const SUBMIT_TOKEN_KEY = 'seller_products_submit_token';

    public function index(Request $request, SellerProductService $productService): View|RedirectResponse
    {
        $data = $productService->getMenuData();
        if ($data['unauthorized']) {
            return $this->handleApiUnauthorized($request, route('seller.products.index'));
        }

        $allDishes = $data['dishes'];
        $search = mb_strtolower(trim((string) $request->query('q', '')));
        $categoryFilter = trim((string) $request->query('category', ''));
        $statusFilter = (string) $request->query('status', 'all');

        $filteredDishes = array_values(array_filter($allDishes, function (array $dish) use ($search, $categoryFilter, $statusFilter): bool {
            $name = mb_strtolower((string) ($dish['name'] ?? ''));
            $desc = mb_strtolower((string) ($dish['description'] ?? ''));
            $cat = trim((string) ($dish['category'] ?? ''));
            $available = (bool) ($dish['available'] ?? true);

            if ($search !== '' && ! str_contains($name, $search) && ! str_contains($desc, $search)) {
                return false;
            }

            if ($categoryFilter !== '' && strcasecmp($cat, $categoryFilter) !== 0) {
                return false;
            }

            if ($statusFilter === 'available' && ! $available) {
                return false;
            }

            if ($statusFilter === 'unavailable' && $available) {
                return false;
            }

            return true;
        }));

        $availableCount = count(array_filter($allDishes, static fn (array $d): bool => (bool) ($d['available'] ?? true)));
        $unavailableCount = count($allDishes) - $availableCount;

        $submitToken = $this->issueSubmitToken($request, self::SUBMIT_TOKEN_KEY);

        return view('seller.products.index', [
            'store' => $data['store'],
            'categories' => $data['categories'],
            'dishes' => $filteredDishes,
            'totalDishes' => count($allDishes),
            'availableCount' => $availableCount,
            'unavailableCount' => $unavailableCount,
            'filters' => [
                'q' => (string) $request->query('q', ''),
                'category' => $categoryFilter,
                'status' => $statusFilter,
            ],
            'apiError' => $data['error'],
            'submitToken' => $submitToken,
        ]);
    }

    public function store(Request $request, SellerProductService $productService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.products.index')
                ->withErrors(['dish' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $this->validateDish($request);

        try {
            $productService->createDish($validated);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.products.index'));
            }

            return redirect()
                ->route('seller.products.index')
                ->withInput()
                ->withErrors(['dish' => $this->friendlyApiError($exception, 'Không thể thêm món mới.')]);
        }

        return redirect()
            ->route('seller.products.index')
            ->with('status', 'Đã thêm món mới thành công.');
    }

    public function update(Request $request, string $dishId, SellerProductService $productService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.products.index')
                ->withErrors(['dish' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $this->validateDish($request);

        try {
            $productService->updateDish($dishId, $validated);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.products.index'));
            }

            return redirect()
                ->route('seller.products.index')
                ->withInput()
                ->withErrors(['dish' => $this->friendlyApiError($exception, 'Không thể cập nhật món ăn.')]);
        }

        return redirect()
            ->route('seller.products.index')
            ->with('status', "Đã cập nhật món #{$dishId} thành công.");
    }

    public function toggle(Request $request, string $dishId, SellerProductService $productService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.products.index')
                ->withErrors(['dish' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $request->validate([
            'available' => ['required', 'boolean'],
        ]);

        $available = (bool) $validated['available'];

        try {
            $productService->toggleAvailability($dishId, $available);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.products.index'));
            }

            return redirect()
                ->route('seller.products.index')
                ->withErrors(['dish' => $this->friendlyApiError($exception, 'Không thể cập nhật trạng thái món.')]);
        }

        return redirect()
            ->route('seller.products.index')
            ->with('status', $available ? "Đã bật bán lại món #{$dishId}." : "Đã đánh dấu tạm hết món #{$dishId}.");
    }

    public function destroy(Request $request, string $dishId, SellerProductService $productService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.products.index')
                ->withErrors(['dish' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        try {
            $productService->deleteDish($dishId);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.products.index'));
            }

            return redirect()
                ->route('seller.products.index')
                ->withErrors(['dish' => $this->friendlyApiError($exception, 'Không thể xóa món ăn.')]);
        }

        return redirect()
            ->route('seller.products.index')
            ->with('status', "Đã xóa món #{$dishId}.");
    }

    public function optionGroups(Request $request, string $dishId, SellerProductService $productService): View|RedirectResponse
    {
        try {
            $groups = $productService->getOptionGroups($dishId);
            $error = null;
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.products.options', ['dishId' => $dishId]));
            }

            $groups = [];
            $error = $this->friendlyApiError($exception, 'Không thể tải nhóm topping của món.');
        }

        $submitToken = $this->issueSubmitToken($request, self::SUBMIT_TOKEN_KEY);

        return view('seller.products.options', [
            'dishId' => $dishId,
            'groups' => $groups,
            'apiError' => $error,
            'submitToken' => $submitToken,
        ]);
    }

    public function saveOptionGroups(Request $request, string $dishId, SellerProductService $productService): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.products.options', ['dishId' => $dishId])
                ->withErrors(['options' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $mode = (string) $request->input('mode', 'replace');

        if ($mode === 'append') {
            $validated = $request->validate([
                'group.name' => ['required', 'string', 'max:120'],
                'group.min_select' => ['required', 'integer', 'min:0'],
                'group.max_select' => ['required', 'integer', 'min:1', 'gte:group.min_select'],
                'group.options' => ['required', 'array', 'min:1', 'max:30'],
                'group.options.*.name' => ['required', 'string', 'max:120'],
                'group.options.*.extra_price' => ['required', 'numeric', 'min:0'],
                'group.options.*.available' => ['nullable', 'boolean'],
            ], [
                'group.name.required' => 'Tên nhóm topping không được để trống.',
                'group.max_select.gte' => 'Số chọn tối đa phải lớn hơn hoặc bằng số chọn tối thiểu.',
                'group.options.required' => 'Nhóm topping phải có ít nhất 1 lựa chọn.',
                'group.options.*.name.required' => 'Tên lựa chọn topping không được để trống.',
            ]);

            try {
                $productService->appendOptionGroup($dishId, $validated['group']);
            } catch (ShopApiException $exception) {
                if ($exception->isUnauthorized()) {
                    return $this->handleApiUnauthorized($request, route('seller.products.options', ['dishId' => $dishId]));
                }

                return redirect()
                    ->route('seller.products.options', ['dishId' => $dishId])
                    ->withInput()
                    ->withErrors(['options' => $this->friendlyApiError($exception, 'Không thể thêm nhóm topping.')]);
            }

            return redirect()
                ->route('seller.products.options', ['dishId' => $dishId])
                ->with('status', 'Đã thêm nhóm topping và đồng bộ toàn bộ nhóm hiện có.');
        }

        $validated = $request->validate([
            'groups' => ['nullable', 'array', 'max:15'],
            'groups.*.id' => ['nullable', 'integer', 'min:1'],
            'groups.*.name' => ['required', 'string', 'max:120'],
            'groups.*.min_select' => ['required', 'integer', 'min:0'],
            'groups.*.max_select' => ['required', 'integer', 'min:1', 'gte:groups.*.min_select'],
            'groups.*.options' => ['required', 'array', 'min:1', 'max:30'],
            'groups.*.options.*.id' => ['nullable', 'integer', 'min:1'],
            'groups.*.options.*.name' => ['required', 'string', 'max:120'],
            'groups.*.options.*.extra_price' => ['required', 'numeric', 'min:0'],
            'groups.*.options.*.available' => ['nullable', 'boolean'],
        ], [
            'groups.*.name.required' => 'Tên nhóm topping không được để trống.',
            'groups.*.max_select.gte' => 'Số chọn tối đa phải lớn hơn hoặc bằng số chọn tối thiểu.',
            'groups.*.options.required' => 'Mỗi nhóm topping phải có ít nhất 1 lựa chọn.',
            'groups.*.options.*.name.required' => 'Tên lựa chọn topping không được để trống.',
        ]);

        try {
            $productService->saveOptionGroups($dishId, $validated['groups'] ?? []);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.products.options', ['dishId' => $dishId]));
            }

            return redirect()
                ->route('seller.products.options', ['dishId' => $dishId])
                ->withInput()
                ->withErrors(['options' => $this->friendlyApiError($exception, 'Không thể lưu nhóm topping.')]);
        }

        return redirect()
            ->route('seller.products.options', ['dishId' => $dishId])
            ->with('status', 'Đã lưu toàn bộ nhóm topping của món.');
    }

    private function validateDish(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category' => ['nullable', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:1'],
            'original_price' => ['nullable', 'integer', 'gte:price'],
            'image_url' => ['nullable', 'url', 'max:1024'],
            'description' => ['nullable', 'string', 'max:2000'],
            'prep_minutes' => ['nullable', 'integer', 'min:1', 'max:180'],
            'available' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Tên món ăn không được để trống.',
            'price.required' => 'Giá bán không được để trống.',
            'price.integer' => 'Giá bán phải là số nguyên.',
            'price.min' => 'Giá bán phải lớn hơn 0.',
            'original_price.integer' => 'Giá gốc phải là số nguyên.',
            'original_price.gte' => 'Giá gốc phải lớn hơn hoặc bằng giá bán.',
            'image_url.url' => 'URL ảnh món không hợp lệ.',
        ]);

        $validated['available'] = $request->boolean('available', true);

        return $validated;
    }
}
