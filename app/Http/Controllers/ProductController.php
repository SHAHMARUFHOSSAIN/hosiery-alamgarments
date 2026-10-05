<?php

namespace App\Http\Controllers;

use App\Models\BillProduct;
use App\Models\BillReturn;
use App\Models\Product;
use App\Models\ProductGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function catalog(Request $request): View
    {
        $query = Product::with('creator');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('unit', 'like', "%{$search}%")
                  ->orWhere('size', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category') && array_key_exists($request->category, Product::categories())) {
            $query->where('category', $request->category);
        }

        if ($request->filled('sub_category') && array_key_exists($request->sub_category, Product::subCategories())) {
            $query->where('sub_category', $request->sub_category);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $products = $query->orderBy('id', 'desc')->paginate(30)->withQueryString();

        return view('products.catalog', compact('products'));
    }

    public function index(Request $request): View
    {
        $period = $request->get('period', 'all');
        $allowedPeriods = ['today', 'week', 'month', 'year', 'all'];
        if (!in_array($period, $allowedPeriods)) {
            $period = 'all';
        }

        $category = $request->get('category', '');
        $category = array_key_exists($category, Product::categories()) ? $category : '';

        $subCategory = $request->get('sub_category', '');
        $subCategory = array_key_exists($subCategory, Product::subCategories()) ? $subCategory : '';

        $topProductsQuery = $this->resolvedProductLines()
            ->select('bp.category', 'bp.sub_category', 'bp.size_name')
            ->selectRaw('SUM(bp.quantity) as total_qty, SUM(bp.price) as total_amount')
            ->groupBy('bp.category', 'bp.sub_category', 'bp.size_name');

        $categoryWiseQuery = $this->resolvedProductLines()
            ->select('bp.category')
            ->selectRaw('COUNT(DISTINCT bp.id) as item_count')
            ->selectRaw('SUM(bp.quantity) as total_qty, SUM(bp.price) as total_amount, COUNT(DISTINCT bp.bill_id) as bill_count')
            ->groupBy('bp.category');

        $userWiseQuery = $this->resolvedProductLines()
            ->join('users', 'bills.user_id', '=', 'users.id')
            ->selectRaw('users.id as user_id, users.name as user_name, SUM(bp.quantity) as total_qty, SUM(bp.price) as total_amount, COUNT(DISTINCT bills.id) as bill_count')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_qty');

        if ($period !== 'all') {
            $ranges = [
                'today' => [now()->startOfDay(), now()->endOfDay()],
                'week' => [now()->startOfWeek(), now()->endOfWeek()],
                'month' => [now()->startOfMonth(), now()->endOfMonth()],
                'year' => [now()->startOfYear(), now()->endOfYear()],
            ];

            $topProductsQuery->whereBetween('bills.report_date', $ranges[$period]);
            $categoryWiseQuery->whereBetween('bills.report_date', $ranges[$period]);
            $userWiseQuery->whereBetween('bills.report_date', $ranges[$period]);
        }

        if ($category !== '') {
            $topProductsQuery->where('bp.category', $category);
            $categoryWiseQuery->where('bp.category', $category);
            $userWiseQuery->where('bp.category', $category);
        }

        if ($subCategory !== '') {
            $topProductsQuery->where('bp.sub_category', $subCategory);
            $categoryWiseQuery->where('bp.sub_category', $subCategory);
            $userWiseQuery->where('bp.sub_category', $subCategory);
        }

        $topProducts = $topProductsQuery->orderByDesc('total_qty')->take(10)->get();
        $categoryWise = $categoryWiseQuery->orderByDesc('total_amount')->get();
        $userWise = $userWiseQuery->get();

        return view('products.index', compact('topProducts', 'categoryWise', 'userWise', 'period', 'category', 'subCategory'));
    }

    /**
     * Goods the customer handed back, which came off the bill total.
     */
    public function returns(Request $request): View
    {
        $period = $request->get('period', 'all');
        $allowedPeriods = ['today', 'week', 'month', 'year', 'all'];
        if (!in_array($period, $allowedPeriods)) {
            $period = 'all';
        }

        $base = BillReturn::query()
            ->join('bills', 'bill_returns.bill_id', '=', 'bills.id');

        if ($period !== 'all') {
            $ranges = [
                'today' => [now()->startOfDay(), now()->endOfDay()],
                'week' => [now()->startOfWeek(), now()->endOfWeek()],
                'month' => [now()->startOfMonth(), now()->endOfMonth()],
                'year' => [now()->startOfYear(), now()->endOfYear()],
            ];
            $base->whereBetween('bills.report_date', $ranges[$period]);
        }

        // Each aggregate query below replaces the select list, so nothing but
        // the grouping keys and aggregates may be selected (MySQL is strict here).
        $byCustomer = (clone $base)
            ->join('customers', 'bills.customer_id', '=', 'customers.id')
            ->selectRaw('bills.customer_id, MAX(customers.name) as customer_name, COUNT(DISTINCT bills.id) as bill_count, SUM(bill_returns.amount) as total_amount')
            ->groupBy('bills.customer_id')
            ->orderByDesc('total_amount')
            ->limit(15)
            ->get();

        // Returns are tracked as a single amount per bill, so the trend is bucketed
        // by month instead of by product category.
        $monthlyRows = (clone $base)
            ->selectRaw('bills.report_date, bill_returns.amount')
            ->orderBy('bills.report_date')
            ->get();

        $byMonth = $monthlyRows
            ->groupBy(fn ($row) => Carbon::parse($row->report_date)->format('Y-m'))
            ->map(fn ($rows, $key) => [
                'month' => $key,
                'label' => Carbon::createFromFormat('Y-m', $key)->format('M Y'),
                'bill_count' => $rows->count(),
                'total_amount' => round((float) $rows->sum('amount'), 2),
            ])
            ->sortByDesc('month')
            ->values();

        // Column whitelist for the sortable details table; the request never reaches
        // the query builder unfiltered.
        $sortColumns = [
            'bill_no' => 'bills.bill_no',
            'report_date' => 'bills.report_date',
            'customer_name' => 'customers.name',
            'bill_amount' => 'bills.bill_amount',
            'amount' => 'bill_returns.amount',
        ];

        // Only scalar strings reach array_key_exists; ?sort[]=... must not blow up.
        $requestedSort = $request->get('sort');
        $sort = is_string($requestedSort) && array_key_exists($requestedSort, $sortColumns)
            ? $requestedSort
            : 'report_date';

        $direction = $request->get('direction') === 'asc' ? 'asc' : 'desc';

        $details = (clone $base)
            ->join('customers', 'bills.customer_id', '=', 'customers.id')
            ->select([
                'bill_returns.id',
                'bill_returns.bill_id',
                'bill_returns.amount',
                'bill_returns.note',
                'bill_returns.created_at',
                'bills.bill_no',
                'bills.bill_amount',
                'bills.report_date',
                'bills.customer_id',
                'customers.name as customer_name',
            ])
            ->orderBy($sortColumns[$sort], $direction)
            ->orderBy('bill_returns.id', $direction)
            ->limit(100)
            ->get();

        $totalAmount = (float) (clone $base)->sum('bill_returns.amount');
        $totalBills = (int) (clone $base)->distinct()->count('bills.id');

        return view('products.returns', compact('byCustomer', 'byMonth', 'details', 'totalAmount', 'totalBills', 'period', 'sort', 'direction'));
    }

    /**
     * Bill product lines with size/category/sub category resolved, falling back
     * to the product catalog for lines saved before those columns existed.
     */
    private function resolvedProductLines(): Builder
    {
        $lines = BillProduct::query()
            ->select('bill_products.id', 'bill_products.bill_id', 'bill_products.quantity', 'bill_products.price')
            ->selectRaw(BillProduct::resolvedCategorySql() . ' as category')
            ->selectRaw(BillProduct::resolvedSubCategorySql() . ' as sub_category')
            ->selectRaw(BillProduct::resolvedSizeSql() . ' as size_name');

        return BillProduct::query()
            ->fromSub($lines, 'bp')
            ->join('bills', 'bp.bill_id', '=', 'bills.id');
    }

    public function search(Request $request): JsonResponse
    {
        $term = $request->get('term', '');

        $products = Product::where('is_active', true)
            ->where('name', 'like', "%{$term}%")
            ->select('id', 'category', 'sub_category', 'name', 'size', 'rate', 'unit')
            ->limit(20)
            ->get();

        return response()->json($products);
    }

    public function store(Request $request)
    {
        $category = $this->normalize($request->input('category'));
        $subCategory = $this->normalize($request->input('sub_category'));
        $size = $this->normalize($request->input('size'));

        $validated = $request->validate([
            'category' => $this->categoryRule(),
            'sub_category' => $this->subCategoryRule(),
            'name' => ['required', 'string', 'max:255', $this->nameUniqueRule($category, $subCategory, $size)],
            'size' => 'nullable|string|max:100',
            'rate' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:50',
        ]);

        Product::create([
            'category' => $category !== '' ? $category : null,
            'sub_category' => $subCategory !== '' ? $subCategory : null,
            'name' => $validated['name'],
            'size' => $size !== '' ? $size : null,
            'rate' => $validated['rate'] ?? null,
            'unit' => $validated['unit'] ?? null,
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);

        if ($request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('products.catalog')->with('success', 'Product created successfully');
    }

    public function update(Request $request, Product $product)
    {
        $category = $this->normalize($request->input('category'));
        $subCategory = $this->normalize($request->input('sub_category'));
        $size = $this->normalize($request->input('size'));

        $validated = $request->validate([
            'category' => $this->categoryRule(),
            'sub_category' => $this->subCategoryRule(),
            'name' => ['required', 'string', 'max:255', $this->nameUniqueRule($category, $subCategory, $size, $product->id)],
            'size' => 'nullable|string|max:100',
            'rate' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ]);

        $product->update([
            'category' => $category !== '' ? $category : null,
            'sub_category' => $subCategory !== '' ? $subCategory : null,
            'name' => $validated['name'],
            'size' => $size !== '' ? $size : null,
            'rate' => $validated['rate'] ?? null,
            'unit' => $validated['unit'] ?? null,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('products.catalog')->with('success', 'Product updated successfully');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('products.catalog')->with('success', 'Product deleted successfully');
    }

    private function normalize($value): string
    {
        return trim((string) $value);
    }

    private function categoryRule(): string
    {
        return 'nullable|string|max:50|in:' . implode(',', array_keys(Product::categories()));
    }

    private function subCategoryRule(): string
    {
        return 'nullable|string|max:50|in:' . implode(',', array_keys(Product::subCategories()));
    }

    private function nameUniqueRule(string $category, string $subCategory, string $size, ?int $ignoreId = null): Unique
    {
        $rule = Rule::unique('products', 'name')->where(function ($query) use ($category, $subCategory, $size) {
            $query->whereRaw('COALESCE(category, "") = ?', [$category])
                  ->whereRaw('COALESCE(sub_category, "") = ?', [$subCategory])
                  ->whereRaw('COALESCE(size, "") = ?', [$size]);
        });

        return $ignoreId ? $rule->ignore($ignoreId) : $rule;
    }

    public function storeCategory(Request $request)
    {
        return $this->storeGroup($request, ProductGroup::TYPE_CATEGORY, 'Category');
    }

    public function storeSubCategory(Request $request)
    {
        return $this->storeGroup($request, ProductGroup::TYPE_SUBCATEGORY, 'Sub Category');
    }

    /**
     * Add a category or sub category. The unique index on (type, key) is what
     * actually keeps two simultaneous adds from clobbering each other.
     */
    private function storeGroup(Request $request, string $type, string $label)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $name = trim($validated['name']);
        $key = $this->configKey($name, $type);

        $existing = ProductGroup::query()
            ->where('type', $type)
            ->pluck('label', 'key')
            ->all();

        // Reuse the existing key when only the capitalisation differs, and
        // refuse a different name that would land on an existing key.
        foreach ($existing as $existingKey => $existingLabel) {
            if (strcasecmp((string) $existingLabel, $name) === 0) {
                $key = $existingKey;
                break;
            }

            if ($existingKey === $key) {
                return $this->rejectDuplicateGroup($request, $name, (string) $existingLabel);
            }
        }

        if (!array_key_exists($key, $existing)) {
            try {
                ProductGroup::create([
                    'type' => $type,
                    'key' => $key,
                    'label' => $name,
                    'is_active' => true,
                ]);
            } catch (UniqueConstraintViolationException $e) {
                // Someone else inserted the same key between the check above
                // and this insert; treat the already stored row as the winner.
                $current = ProductGroup::query()
                    ->where('type', $type)
                    ->where('key', $key)
                    ->value('label');

                return $this->rejectDuplicateGroup($request, $name, (string) $current);
            }

            Product::flushGroupCache();
        }

        $options = ProductGroup::query()
            ->where('type', $type)
            ->where('is_active', true)
            ->orderBy('label')
            ->pluck('label', 'key')
            ->all();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'key' => $key,
                'label' => $name,
                $type === ProductGroup::TYPE_CATEGORY ? 'categories' : 'subcategories' => $options,
            ]);
        }

        return redirect()->back()->with('success', $label . ' added successfully');
    }

    /**
     * Two different names can slug down to the same key ("T Shirt Set" and
     * "T-Shirt Set"). Silently keeping the old one would look like the save
     * worked, so report the clash instead.
     */
    private function rejectDuplicateGroup(Request $request, string $name, string $existingLabel)
    {
        $message = __('":name" already exists as ":existing". Please use a different name.', [
            'name' => $name,
            'existing' => $existingLabel,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return redirect()->back()->with('error', $message);
    }

    /**
     * Build a readable storage key for a new category or sub category: lower
     * case with single dashes, so "T Shirt Set" becomes "t-shirt-set".
     *
     * Names that are not Latin (Bengali, for example) cannot be transliterated
     * without a dictionary, so those keep the original text as the key. That
     * stays readable and unique instead of degrading into a random hash.
     */
    private function configKey(string $name, string $fallbackPrefix): string
    {
        $key = strtolower(trim($name));
        $key = preg_replace('/[^a-z0-9]+/', '-', $key);
        $key = trim((string) $key, '-');

        if ($key !== '') {
            return $key;
        }

        // No Latin characters at all: fall back to the trimmed original. Bengali
        // vowel signs are combining marks (\p{M}) rather than letters, so they
        // have to be kept explicitly or "জুতা" turns into "জ-ত".
        $unicodeKey = preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', trim($name));
        $unicodeKey = trim((string) $unicodeKey, '-');

        if ($unicodeKey !== '') {
            return mb_strtolower($unicodeKey);
        }

        return $fallbackPrefix . '-' . substr(md5($name . microtime(true)), 0, 6);
    }

}
