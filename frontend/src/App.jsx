import React, { useState, useMemo, useEffect } from 'react';
import Navbar from './components/Navbar';
import ProductGrid from './components/ProductGrid';
import ProductDetail from './components/ProductDetail';
import CartPage from './components/CartPage';
import CheckoutPage from './components/CheckoutPage';
import OrderSuccessPage from './components/OrderSuccessPage';
import OrderListPage from './components/OrderListPage';
import MyOrdersPage from './components/MyOrdersPage';
import MyOrderDetailPage from './components/MyOrderDetailPage';
import OrderDetailPage from './components/OrderDetailPage';
import FinancialTransactionsPage from './components/FinancialTransactionsPage';
import StockManagementPage from './components/StockManagementPage';
import SizeChartListPage from './components/SizeChartListPage';
import SizeChartCreatePage from './components/SizeChartCreatePage';
import SizeChartEditPage from './components/SizeChartEditPage';
import { stockOpnameService } from './services/stockOpnameService';
import TemplateManagementPage from './components/TemplateManagementPage';
import ExpeditionSettingsPage from './components/ExpeditionSettingsPage';
import SystemSettingsHub from './components/SystemSettingsHub';
import LoginPage from './components/LoginPage';
import AuthCallbackPage from './components/AuthCallbackPage';
import LegalPage from './components/LegalPage';
import { storeService } from './services/storeService';
import { storefrontService } from './services/storefrontService';
import RegisterPage from './components/RegisterPage';
import ForgotPasswordPage from './components/ForgotPasswordPage';
import ResetPasswordPage from './components/ResetPasswordPage';
import EmailVerifiedPage from './components/EmailVerifiedPage';
import EmailVerificationBanner from './components/organisms/EmailVerificationBanner';
import ProfilePage from './components/ProfilePage';
import ProductListPage from './components/ProductListPage';
import ProductCreateForm from './components/ProductCreateForm';
import ProductEditForm from './components/ProductEditForm';
import CategoryListPage from './components/CategoryListPage';
import CategoryCreatePage from './components/CategoryCreatePage';
import CategoryEditPage from './components/CategoryEditPage';
import SupplierCreatePage from './components/SupplierCreatePage';
import SupplierEditPage from './components/SupplierEditPage';
import ExpeditionCreatePage from './components/ExpeditionCreatePage';
import ExpeditionEditPage from './components/ExpeditionEditPage';
import WarehouseListPage from './components/WarehouseListPage';
import WarehouseCreatePage from './components/WarehouseCreatePage';
import WarehouseEditPage from './components/WarehouseEditPage';
import MenuListPage from './components/MenuListPage';
import MenuCreatePage from './components/MenuCreatePage';
import MenuEditPage from './components/MenuEditPage';
import UserListPage from './components/UserListPage';
import UserCreatePage from './components/UserCreatePage';
import UserEditPage from './components/UserEditPage';
import UserRoleAssignPage from './components/UserRoleAssignPage';
import RoleListPage from './components/RoleListPage';
import RoleCreatePage from './components/RoleCreatePage';
import RoleEditPage from './components/RoleEditPage';
import RoleMenuMappingPage from './components/RoleMenuMappingPage';
import StockOpnameListPage from './components/StockOpnameListPage';
import StockOpnameCreatePage from './components/StockOpnameCreatePage';
import StockOpnameDetailPage from './components/StockOpnameDetailPage';
import ReviewListPage from './components/ReviewListPage';
import ReviewCreatePage from './components/ReviewCreatePage';
import ReturnListPage from './components/ReturnListPage';
import ReturnDetailPage from './components/ReturnDetailPage';
import ReturnRequestPage from './components/ReturnRequestPage';
import FinancialTransactionCreatePage from './components/FinancialTransactionCreatePage';
import JournalEntriesPage from './components/JournalEntriesPage';
import IncomeStatementPage from './components/IncomeStatementPage';
import TrialBalancePage from './components/TrialBalancePage';
import VendorAgingPage from './components/VendorAgingPage';
import ProfitReportPage from './components/ProfitReportPage';
import PurchaseOrderCreatePage from './components/PurchaseOrderCreatePage';
import HeroCampaignBanner from './components/HeroCampaignBanner';
import PromoBanner from './components/PromoBanner';
import PopularChipsBar from './components/PopularChipsBar';
import TuskoClubBanner from './components/TuskoClubBanner';
import Footer from './components/Footer';
import AdminSidebar from './components/AdminSidebar';
import AdminDashboardPage from './components/AdminDashboardPage';
import PurchaseOrderListPage from './components/PurchaseOrderListPage';
import PurchaseOrderDetailPage from './components/PurchaseOrderDetailPage';
import GoodsReceiptListPage from './components/GoodsReceiptListPage';
import GoodsReceivingDetailPage from './components/GoodsReceivingDetailPage';
import VendorBillListPage from './components/VendorBillListPage';
import VendorBillDetailPage from './components/VendorBillDetailPage';
import SupplierListPage from './components/SupplierListPage';
import VoucherListPage from './components/VoucherListPage';
import VoucherCreatePage from './components/VoucherCreatePage';
import VoucherEditPage from './components/VoucherEditPage';
import CashAccountsPage from './components/CashAccountsPage';
import CashAccountCreatePage from './components/CashAccountCreatePage';
import CashAccountEditPage from './components/CashAccountEditPage';
import BankAccountsPage from './components/BankAccountsPage';
import BankAccountCreatePage from './components/BankAccountCreatePage';
import BankAccountEditPage from './components/BankAccountEditPage';
import ChartOfAccountsPage from './components/ChartOfAccountsPage';
import ChartOfAccountCreatePage from './components/ChartOfAccountCreatePage';
import ChartOfAccountEditPage from './components/ChartOfAccountEditPage';
import BanksPage from './components/BanksPage';
import BankCreatePage from './components/BankCreatePage';
import BankEditPage from './components/BankEditPage';
import PaymentMethodsPage from './components/PaymentMethodsPage';
import PaymentMethodCreatePage from './components/PaymentMethodCreatePage';
import PaymentMethodEditPage from './components/PaymentMethodEditPage';
import { authService } from './services/authService';
import { cartService } from './services/cartService';
import { categoryService } from './services/categoryService';
import { productService } from './services/productService';
import { orderService } from './services/orderService';
import { useProductTableStore } from './stores/useProductTableStore';
import { useOrderTableStore } from './stores/useOrderTableStore';
import { useMenuStore } from './stores/useMenuStore';
import { isViewAllowedByMenus } from './utils/menuAccess';
import { formatRupiah } from './utils/formatters';
import { CheckCircle2, AlertCircle, X, Filter, Loader2 } from 'lucide-react';

const VALID_VIEWS = [
  'admin-dashboard',
  'catalog',
  'detail',
  'cart',
  'checkout',
  'order-success',
  'orders',
  'order-detail',
  'my-orders',
  'my-order-detail',
  'procurement',
  'procurement-pos',
  'procurement-grn',
  'procurement-grn-detail',
  'procurement-bills',
  'procurement-bill-detail',
  'suppliers-admin',
  'transactions',
  'stock',
  'templates',
  'expeditions',
  'products-admin',
  'categories-admin',
  'category-create',
  'category-edit',
  'suppliers-admin',
  'supplier-create',
  'supplier-edit',
      'vouchers-admin',
      'voucher-create',
      'voucher-edit',
      'product-create', 
  'product-edit',
  'size-charts-admin',
  'size-chart-create',
  'cash-accounts',
  'cash-account-create',
  'cash-account-edit',
  'bank-accounts',
  'bank-account-create',
  'bank-account-edit',
  'chart-of-accounts',
  'chart-of-account-create',
  'chart-of-account-edit',
  'banks',
  'bank-create',
  'bank-edit',
  'transactions',
  'transaction-create',
  'journal',
  'income-statement',
  'trial-balance',
  'vendor-aging',
  'profit-report',
  'procurement-po-create',
  'procurement-po-detail',
  'payment-methods',
  'payment-method-create',
  'payment-method-edit',
  'expeditions',
  'expedition-create',
  'expedition-edit',
  'warehouses-admin',
  'warehouse-create',
  'warehouse-edit',
  'menus-admin',
  'menu-create',
  'menu-edit',
  'users-admin',
  'user-create',
  'user-edit',
  'user-roles',
  'roles-admin',
  'role-create',
  'role-edit',
  'role-menu',
  'stock-opname',
  'stock-opname-create',
  'stock-opname-detail',
  'reviews-admin',
  'review-create',
  'returns-admin',
  'return-detail',
  'return-request',
  'settings',
  'login',
  'auth-callback',
  'about',
  'contact',
  'terms',
  'privacy',
  'refund',
  'shipping',
  'faq',
  'register',
  'forgot-password',
  'reset-password',
  'email-verified',
  'profile',
];

// View inti area admin (dipakai untuk layout & guard akses menu T37.9).
const ADMIN_CORE_VIEWS = [
  'admin-dashboard',
  'products-admin',
  'categories-admin',
  'category-create',
  'category-edit',
  'size-charts-admin',
  'size-chart-create',
  'size-chart-edit',
  'warehouses-admin',
  'warehouse-create',
  'warehouse-edit',
  'menus-admin',
  'menu-create',
  'menu-edit',
  'users-admin',
  'user-create',
  'user-edit',
  'user-roles',
  'roles-admin',
  'role-create',
  'role-edit',
  'role-menu',
  'stock-opname',
  'stock-opname-create',
  'stock-opname-detail',
  'reviews-admin',
  'returns-admin',
  'return-detail',
  'suppliers-admin',
  'supplier-create',
  'supplier-edit',
  'vouchers-admin',
  'voucher-create',
  'voucher-edit',
  'product-create',
  'product-edit',
  'stock',
  'procurement',
  'procurement-pos',
  'procurement-po-create',
  'procurement-po-detail',
  'procurement-grn',
  'procurement-grn-detail',
  'procurement-bills',
  'procurement-bill-detail',
  'templates',
  'expeditions',
  'expedition-create',
  'expedition-edit',
  'cash-accounts',
  'cash-account-create',
  'cash-account-edit',
  'bank-accounts',
  'bank-account-create',
  'bank-account-edit',
  'chart-of-accounts',
  'chart-of-account-create',
  'chart-of-account-edit',
  'banks',
  'bank-create',
  'bank-edit',
  'transactions',
  'transaction-create',
  'journal',
  'income-statement',
  'trial-balance',
  'vendor-aging',
  'profit-report',
  'payment-methods',
  'payment-method-create',
  'payment-method-edit',
  'settings'
];

const getViewFromPathOrHash = () => {
  try {
    const rawPath = window.location.pathname.replace(/\/+$/, '');
    if (rawPath === '/admin/dashboard' || rawPath === '/admin') {
      return 'admin-dashboard';
    }
    if (rawPath === '/admin/products' || rawPath === '/admin/product') return 'products-admin';
    if (rawPath === '/admin/categories' || rawPath === '/admin/category') return 'categories-admin';
    if (rawPath === '/admin/categories/create') return 'category-create';
    if (rawPath === '/admin/size-chart' || rawPath === '/admin/size-charts') return 'size-charts-admin';
    if (rawPath === '/admin/size-chart/create') return 'size-chart-create';
    if (rawPath === '/admin/warehouses' || rawPath === '/admin/warehouse' || rawPath === '/admin/inventory/warehouses') return 'warehouses-admin';
    if (rawPath === '/admin/warehouses/create' || rawPath === '/admin/inventory/warehouses/create') return 'warehouse-create';
    if (rawPath === '/admin/menus' || rawPath === '/admin/menu') return 'menus-admin';
    if (rawPath === '/admin/menus/create' || rawPath === '/admin/menu/create') return 'menu-create';
    if (rawPath.startsWith('/admin/menus/') || rawPath.startsWith('/admin/menu/')) return 'menus-admin';
    if (rawPath === '/admin/users' || rawPath === '/admin/user') return 'users-admin';
    if (rawPath === '/admin/users/create' || rawPath === '/admin/user/create') return 'user-create';
    if (rawPath === '/admin/users/roles' || rawPath === '/admin/user/roles') return 'user-roles';
    if (rawPath.startsWith('/admin/users/') || rawPath.startsWith('/admin/user/')) return 'users-admin';
    if (rawPath === '/admin/roles' || rawPath === '/admin/role') return 'roles-admin';
    if (rawPath === '/admin/role-menu' || rawPath === '/admin/roles/mapping') return 'role-menu';
    if (rawPath === '/admin/roles/create' || rawPath === '/admin/role/create') return 'role-create';
    if (rawPath.startsWith('/admin/roles/') || rawPath.startsWith('/admin/role/')) return 'roles-admin';
    if (rawPath === '/admin/stock-opname' || rawPath === '/admin/stock-opnames') return 'stock-opname';
    if (rawPath === '/admin/stock-opname/create') return 'stock-opname-create';
    if (rawPath.startsWith('/admin/stock-opname/')) return 'stock-opname-detail';
    if (rawPath === '/admin/reviews' || rawPath === '/admin/review') return 'reviews-admin';
    if (rawPath === '/reviews/create') return 'review-create';
    if (rawPath === '/admin/returns' || rawPath === '/admin/return') return 'returns-admin';
    if (rawPath === '/returns/request') return 'return-request';
    if (rawPath === '/admin/suppliers' || rawPath === '/admin/supplier') return 'suppliers-admin';
    if (rawPath === '/admin/suppliers/create') return 'supplier-create';
    if (rawPath === '/admin/vouchers' || rawPath === '/admin/voucher') return 'vouchers-admin';
    if (rawPath === '/admin/vouchers/create' || rawPath === '/admin/voucher/create') return 'voucher-create';
    if (rawPath === '/admin/stock' || rawPath === '/admin/stocks' || rawPath === '/admin/inventory') return 'stock';
    if (rawPath === '/admin/orders' || rawPath === '/admin/order') return 'orders';
    if (rawPath === '/orders') return 'my-orders';
    if (rawPath === '/orders/detail') return 'my-order-detail';
    if (rawPath === '/admin/procurement') return 'procurement-pos';
    if (rawPath === '/admin/procurement/pos' || rawPath === '/admin/procurement/po') return 'procurement-pos';
    if (rawPath === '/admin/procurement/grn') return 'procurement-grn';
    if (rawPath === '/admin/procurement/grn/detail') return 'procurement-grn-detail';
    if (rawPath === '/admin/procurement/bills' || rawPath === '/admin/procurement/bill') return 'procurement-bills';
    if (rawPath === '/admin/procurement/bills/detail' || rawPath === '/admin/procurement/bill/detail') return 'procurement-bill-detail';
    if (rawPath === '/admin/cash-accounts' || rawPath === '/admin/cash-account') return 'cash-accounts';
    if (rawPath === '/admin/cash-accounts/create' || rawPath === '/admin/cash-account/create') return 'cash-account-create';
    if (rawPath.startsWith('/admin/cash-accounts/') && rawPath.endsWith('/edit')) return 'cash-account-edit';
    if (rawPath === '/admin/bank-accounts' || rawPath === '/admin/bank-account') return 'bank-accounts';
    if (rawPath === '/admin/bank-accounts/create' || rawPath === '/admin/bank-account/create') return 'bank-account-create';
    if (rawPath.startsWith('/admin/bank-accounts/') && rawPath.endsWith('/edit')) return 'bank-account-edit';
    if (rawPath === '/admin/chart-of-accounts' || rawPath === '/admin/chart-of-account') return 'chart-of-accounts';
    if (rawPath === '/admin/chart-of-accounts/create' || rawPath === '/admin/chart-of-account/create') return 'chart-of-account-create';
    if (rawPath.startsWith('/admin/chart-of-accounts/') && rawPath.endsWith('/edit')) return 'chart-of-account-edit';
    if (rawPath === '/admin/banks' || rawPath === '/admin/bank') return 'banks';
    if (rawPath === '/admin/banks/create' || rawPath === '/admin/bank/create') return 'bank-create';
    if (rawPath.startsWith('/admin/banks/') && rawPath.endsWith('/edit')) return 'bank-edit';
    if (rawPath === '/admin/payment-methods' || rawPath === '/admin/payment-method') return 'payment-methods';
    if (rawPath === '/admin/payment-methods/create') return 'payment-method-create';
    if (rawPath.startsWith('/admin/payment-methods/') && rawPath.endsWith('/edit')) return 'payment-method-edit';
    if (rawPath === '/admin/transactions' || rawPath === '/admin/transaction') return 'transactions';
    if (rawPath === '/admin/transactions/create') return 'transaction-create';
    if (rawPath === '/admin/journal') return 'journal';
    if (rawPath === '/admin/reports/income-statement') return 'income-statement';
    if (rawPath === '/admin/reports/trial-balance') return 'trial-balance';
    if (rawPath === '/admin/reports/vendor-aging') return 'vendor-aging';
    if (rawPath === '/admin/reports/profit') return 'profit-report';
    if (rawPath === '/admin/expeditions' || rawPath === '/admin/expedition') return 'expeditions';
    if (rawPath === '/admin/expeditions/create') return 'expedition-create';
    if (rawPath === '/admin/templates' || rawPath === '/admin/template') return 'templates';
    if (rawPath === '/admin/settings' || rawPath === '/admin/setting') return 'settings';
    if (rawPath === '/admin/products/create' || rawPath === '/admin/product/create') return 'product-create';
    if (rawPath === '/admin/procurement/pos/create') return 'procurement-po-create';
    if (rawPath.startsWith('/admin/procurement/pos/')) return 'procurement-po-detail';
    if (rawPath === '/login') return 'login';
    if (rawPath === '/auth/callback') return 'auth-callback';
    if (rawPath === '/tentang') return 'about';
    if (rawPath === '/kontak') return 'contact';
    if (rawPath === '/syarat-ketentuan') return 'terms';
    if (rawPath === '/kebijakan-privasi') return 'privacy';
    if (rawPath === '/kebijakan-pengembalian') return 'refund';
    if (rawPath === '/kebijakan-pengiriman') return 'shipping';
    if (rawPath === '/faq') return 'faq';
    if (rawPath === '/register') return 'register';
    if (rawPath === '/forgot-password') return 'forgot-password';
    if (rawPath === '/reset-password') return 'reset-password';
    if (rawPath === '/email-verified') return 'email-verified';
    if (rawPath === '/profile') return 'profile';
    if (rawPath === '/cart') return 'cart';
    if (rawPath === '/checkout') return 'checkout';
    if (rawPath === '/order-success') return 'order-success';
    const hashFull = window.location.hash.replace(/^#\/?/, '').trim();
    const hashCheck = hashFull.split('?')[0].trim();
    if (rawPath === '') {
      if (!hashCheck || hashCheck === 'catalog') {
        return 'catalog';
      }
    }

    if (hashCheck === 'admin/dashboard' || hashCheck === 'admin') {
      return 'admin-dashboard';
    }
    if (hashCheck && VALID_VIEWS.includes(hashCheck)) {
      return hashCheck;
    }
  } catch {
    // ignore
  }
  return null;
};

// Ekstraksi parameter detail dari URL hash atau search
const getProductParamFromUrl = () => {
  try {
    const hashFull = window.location.hash.replace(/^#\/?/, '').trim();
    if (hashFull.startsWith('detail')) {
      const qIndex = hashFull.indexOf('?');
      if (qIndex !== -1) {
        const params = new URLSearchParams(hashFull.slice(qIndex + 1));
        const id = params.get('id') || params.get('slug');
        if (id) return id;
      }
      const slashParts = hashFull.split('/');
      if (slashParts.length > 1 && slashParts[1] && !slashParts[1].startsWith('?')) {
        return slashParts[1].split('?')[0];
      }
    }
    const urlParams = new URLSearchParams(window.location.search);
    const searchId = urlParams.get('id') || urlParams.get('product_id') || urlParams.get('slug');
    if (searchId) return searchId;
  } catch {
    // ignore
  }
  return null;
};

const getInitialView = () => {
  const fromPathOrHash = getViewFromPathOrHash();
  const rawView = fromPathOrHash || (() => {
    try {
      return localStorage.getItem('tusko_current_view');
    } catch {
      return null;
    }
  })();

  if (rawView && VALID_VIEWS.includes(rawView)) {
    if (rawView === 'detail') {
      const urlProdParam = getProductParamFromUrl();
      if (urlProdParam) return 'detail';
      try {
        const savedProdId = localStorage.getItem('tusko_selected_product_id');
        if (!savedProdId) return 'catalog';
      } catch {
        return 'catalog';
      }
    }
    if (rawView === 'product-edit') {
      return 'products-admin';
    }
    if (rawView === 'category-edit') {
      return 'categories-admin';
    }
    if (rawView === 'warehouse-edit') {
      return 'warehouses-admin';
    }
    if (rawView === 'menu-edit') {
      return 'menus-admin';
    }
    if (rawView === 'user-edit' || rawView === 'user-roles') {
      return 'users-admin';
    }
    if (rawView === 'role-edit') {
      return 'roles-admin';
    }
    if (rawView === 'stock-opname-create') {
      return 'stock-opname-create';
    }
    if (rawView === 'stock-opname-detail') {
      return 'stock-opname-detail';
    }
    if (rawView === 'supplier-edit') {
      return 'suppliers-admin';
    }
    if (rawView === 'voucher-edit') {
      return 'vouchers-admin';
    }
    if (rawView === 'expedition-edit') {
      return 'expeditions';
    }
    if (rawView === 'order-success') {
      // Jangan arahkan ke antrean admin; OrderSuccessPage menangani orderData null.
      return 'order-success';
    }
    return rawView;
  }

  return 'catalog';
};

// Normalisasi item keranjang dari API ke bentuk yang dipakai komponen storefront.
// Persistensi pilihan checkout agar tahan refresh (sessionStorage, prefix tusko_).
const CHECKOUT_STORAGE_KEY = 'tusko_checkout_items';
const CHECKOUT_COUPON_STORAGE_KEY = 'tusko_checkout_coupon';

const readStoredCheckoutItems = () => {
  try {
    const raw = sessionStorage.getItem(CHECKOUT_STORAGE_KEY);
    const parsed = raw ? JSON.parse(raw) : [];
    return Array.isArray(parsed) ? parsed : [];
  } catch {
    return [];
  }
};

const writeStoredCheckoutItems = (items) => {
  try {
    if (Array.isArray(items) && items.length > 0) {
      sessionStorage.setItem(CHECKOUT_STORAGE_KEY, JSON.stringify(items));
    } else {
      sessionStorage.removeItem(CHECKOUT_STORAGE_KEY);
    }
  } catch {
    // abaikan
  }
};

const readStoredCheckoutCoupon = () => {
  try {
    const raw = sessionStorage.getItem(CHECKOUT_COUPON_STORAGE_KEY);
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
};

const writeStoredCheckoutCoupon = (coupon) => {
  try {
    if (coupon && typeof coupon === 'object') {
      sessionStorage.setItem(CHECKOUT_COUPON_STORAGE_KEY, JSON.stringify(coupon));
    } else {
      sessionStorage.removeItem(CHECKOUT_COUPON_STORAGE_KEY);
    }
  } catch {
    // abaikan
  }
};

const mapCartItems = (cartData) =>
  (cartData?.items || []).map((item) => ({
    id: item.id,
    product_id: item.product_id ?? item.product?.id,
    product_variant_id: item.product_variant_id ?? null,
    name: item.product?.name || 'Produk',
    price: Number(item.product?.price ?? 0),
    image_url: item.product?.image_url || '',
    stock: Number(item.available_stock ?? item.product?.stock ?? 0),
    quantity: Number(item.quantity ?? 1),
    notes: item.notes || '',
    subtotal: Number(item.subtotal ?? 0),
    weight: Number(item.product?.weight ?? 0),
    length_cm: Number(item.product?.length_cm ?? 0),
    width_cm: Number(item.product?.width_cm ?? 0),
    height_cm: Number(item.product?.height_cm ?? 0),
    seller_name: item.product?.store_name ?? null,
    location: item.product?.warehouse_name ?? null,
    is_official: item.product?.is_official ?? true,
    free_shipping: item.product?.free_shipping ?? false,
  }));

export default function App() {
  const [currentUser, setCurrentUser] = useState(() => {
    try {
      const saved = localStorage.getItem('tusko_current_user') || localStorage.getItem('tusko_auth_user');
      return saved ? JSON.parse(saved) : null;
    } catch {
      return null;
    }
  });

  const handleUpdateUser = (user) => {
    setCurrentUser(user);
    if (user) {
      try {
        localStorage.setItem('tusko_current_user', JSON.stringify(user));
      } catch {
        // ignore
      }
    } else {
      try {
        localStorage.removeItem('tusko_current_user');
      } catch {
        // ignore
      }
    }
  };

  const [products, setProducts] = useState([]);
  const [isLoadingProducts, setIsLoadingProducts] = useState(true);
  const [categories, setCategories] = useState([]);

  // Fetch categories from server on mount
  useEffect(() => {
    categoryService.fetchCategories({ all: true })
      .then(res => {
        if (res && res.data) {
          setCategories(res.data);
        }
      })
      .catch(err => console.warn('categoryService initial load:', err));
  }, []);

  // Fetch products from server on mount
  useEffect(() => {
    setIsLoadingProducts(true);
    productService.fetchProducts({ include_inactive: true })
      .then(res => {
        if (res && res.data && res.data.length > 0) {
          setProducts(res.data);
        }
      })
      .catch(err => console.warn('productService initial load:', err))
      .finally(() => setIsLoadingProducts(false));
  }, []);

  // Menu navigasi dari DB (T37.7): dimuat saat login, direset saat logout.
  const fetchAuthMenus = useMenuStore((state) => state.fetchMenus);
  const resetAuthMenus = useMenuStore((state) => state.resetMenus);
  const authAdminMenus = useMenuStore((state) => state.adminMenus);
  const authStorefrontMenus = useMenuStore((state) => state.storefrontMenus);
  const authMenusLoaded = useMenuStore((state) => state.isLoaded);
  const authIsAdmin = useMenuStore((state) => state.isAdmin);

  useEffect(() => {
    // Reset dulu agar guard tidak memakai menu lama (mis. status tamu) sebelum
    // menu user terbaru selesai dimuat — mencegah "Akses ditolak" palsu saat login admin.
    resetAuthMenus();
    fetchAuthMenus();
  }, [currentUser?.id, fetchAuthMenus, resetAuthMenus]);

  const [selectedProduct, setSelectedProduct] = useState(null);
  const [editingProduct, setEditingProduct] = useState(null);
  const [editingSizeChartId, setEditingSizeChartId] = useState(null);
  const [editingCategory, setEditingCategory] = useState(null);
  const [editingWarehouse, setEditingWarehouse] = useState(null);
  const [editingMenu, setEditingMenu] = useState(null);
  const [editingUser, setEditingUser] = useState(null);
  const [editingRole, setEditingRole] = useState(null);
  const [editingOpname, setEditingOpname] = useState(null);
  const [reviewContext, setReviewContext] = useState(null);
  const [editingReturn, setEditingReturn] = useState(null);
  const [returnContext, setReturnContext] = useState(null);
  const [editingVendor, setEditingVendor] = useState(null);
  const [editingVoucher, setEditingVoucher] = useState(null);
  const [editingExpedition, setEditingExpedition] = useState(null);
  const [editingCashAccountId, setEditingCashAccountId] = useState(null);
  const [editingBankAccountId, setEditingBankAccountId] = useState(null);
  const [editingCoaId, setEditingCoaId] = useState(null);
  const [editingBankId, setEditingBankId] = useState(null);
  const [editingPaymentMethodId, setEditingPaymentMethodId] = useState(null);
  const [currentView, setCurrentView] = useState(getInitialView); // 'catalog' | 'detail' | 'cart' | 'checkout' | 'order-success' | 'orders' | 'order-detail' | 'transactions' | 'stock' | 'login' | 'profile'
  // T42: profil toko dinamis (dari Settings Hub) untuk footer & halaman legal.
  const [storeProfile, setStoreProfile] = useState({});
  // T43: pohon kategori navbar (dinamis, diatur admin).
  const [navCategories, setNavCategories] = useState([]);
  // T43: konten halaman depan (hero/section/club) dinamis dari Settings Hub.
  const [storefrontContent, setStorefrontContent] = useState({});

  useEffect(() => {
    let active = true;
    storeService.getStoreProfile()
      .then((profile) => { if (active) setStoreProfile(profile || {}); })
      .catch(() => {});
    storefrontService.getNavbar()
      .then((tree) => { if (active) setNavCategories(Array.isArray(tree) ? tree : []); })
      .catch(() => {});
    storefrontService.getContent()
      .then((content) => { if (active) setStorefrontContent(content || {}); })
      .catch(() => {});
    return () => { active = false; };
  }, []);
  const [checkoutItems, setCheckoutItems] = useState([]);
  const [checkoutCoupon, setCheckoutCoupon] = useState(() => readStoredCheckoutCoupon());
  const [myOrderRef, setMyOrderRef] = useState(null);
  const [myOrderInitial, setMyOrderInitial] = useState(null);
  const [myOrderAutoPay, setMyOrderAutoPay] = useState(false);
  const [lastCompletedOrder, setLastCompletedOrder] = useState(null);
  const [selectedOrderForDetail, setSelectedOrderForDetail] = useState(null);
  const [selectedPoForDetail, setSelectedPoForDetail] = useState(null);
  const [poReceiveMode, setPoReceiveMode] = useState(false);
  const [selectedGrnForDetail, setSelectedGrnForDetail] = useState(null);
  const [selectedBillForDetail, setSelectedBillForDetail] = useState(null);
  const [billPayMode, setBillPayMode] = useState(false);
  const [orders, setOrders] = useState([]);
  const [transactions, setTransactions] = useState([]);
  const [inventory, setInventory] = useState([]);
  const [stockLogs, setStockLogs] = useState([]);
  const [expeditions, setExpeditions] = useState([]);
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedCategoryId, setSelectedCategoryId] = useState(null);
  const [sortBy, setSortBy] = useState('relevant');
  
  // Advanced filters
  const [minPrice, setMinPrice] = useState('');
  const [maxPrice, setMaxPrice] = useState('');
  const [onlyOfficial, setOnlyOfficial] = useState(false);
  const [onlyFreeShipping, setOnlyFreeShipping] = useState(false);
  const [onlyDiscount, setOnlyDiscount] = useState(false);
  const [minRating, setMinRating] = useState(0);
  const [selectedLocation, setSelectedLocation] = useState('');
  const [isMobileFilterOpen, setIsMobileFilterOpen] = useState(false);
  const [pendingCartAction, setPendingCartAction] = useState(null);

  // Initial cart starts empty
  const [cart, setCart] = useState([]);
  const [isLoadingCart, setIsLoadingCart] = useState(true);
  
  const [toastMessage, setToastMessage] = useState(null);

  const showToast = (msg, options = {}) => {
    if (!msg) {
      setToastMessage(null);
      return;
    }
    const toastData = typeof msg === 'string'
      ? { message: msg, showCart: !!options?.showCart, type: options?.type || 'success' }
      : { message: msg?.message || '', showCart: !!msg?.showCart, type: msg?.type || 'success' };
    setToastMessage(toastData);
    setTimeout(() => setToastMessage(null), 3500);
  };

  // Guard akses halaman admin berbasis menu per-role (T37.9): bila view tidak
  // diizinkan menu user, alihkan ke katalog + Toast (bukan halaman dead).
  useEffect(() => {
    if (!currentUser || !authMenusLoaded) return;
    if (!ADMIN_CORE_VIEWS.includes(currentView)) return;

    // Superadmin (role 'admin') selalu boleh masuk (konsisten dgn backend isAdmin()
    // yang fallback ke role==='admin'); role admin lain mengikuti cakupan menu.
    const isSuperAdmin = currentUser?.role === 'admin';
    if (isSuperAdmin || (authIsAdmin && isViewAllowedByMenus(currentView, authAdminMenus))) return;

    showToast('Akses ditolak. Halaman ini tidak tersedia untuk peran Anda.', { type: 'error' });
    setCurrentView('catalog');
  }, [currentView, currentUser, authMenusLoaded, authAdminMenus, authIsAdmin]);

  // Muat ulang keranjang dari API (akun via token, guest via session_id).
  const refreshCart = async () => {
    setIsLoadingCart(true);
    try {
      const cartData = await cartService.getCart();
      setCart(mapCartItems(cartData));
    } catch (err) {
      console.warn('Gagal memuat keranjang dari server:', err);
    } finally {
      setIsLoadingCart(false);
    }
  };

  useEffect(() => {
    refreshCart();
  }, [currentUser?.id]);

  // Checkout: simpan pilihan ke sessionStorage (tahan refresh). Bila benar-benar tidak
  // ada data checkout, kembali ke keranjang agar tidak menampilkan halaman checkout kosong.
  useEffect(() => {
    if (currentView !== 'checkout') return undefined;

    if (checkoutItems.length > 0) {
      writeStoredCheckoutItems(checkoutItems);
      return undefined;
    }

    const stored = readStoredCheckoutItems();
    if (stored.length > 0) {
      setCheckoutItems(stored);
      return undefined;
    }

    showToast('Silakan pilih produk dari keranjang sebelum checkout.', { type: 'info' });
    setCurrentView('cart');
    return undefined;
  }, [currentView, checkoutItems.length]);

  const handleSwitchUser = (demoUser) => {
    handleUpdateUser(demoUser);
    showToast(`Beralih ke akun demo: ${demoUser.name} (${demoUser.role === 'admin' ? '🛡️ Super Admin' : 'Member'})`);
    if (demoUser?.role === 'admin') {
      setCurrentView('admin-dashboard');
      window.history.pushState(null, '', '/admin/dashboard');
    }
  };

  const handleLogout = async () => {
    try {
      await authService.logout();
    } catch {
      // ignore
    }
    handleUpdateUser(null);

    // Bersihkan state belanja milik sesi login agar tidak terbawa ke sesi guest.
    writeStoredCheckoutItems([]);
    writeStoredCheckoutCoupon(null);
    setCheckoutItems([]);
    setCheckoutCoupon(null);
    setCart([]);

    showToast('Anda telah keluar dari akun (Logout).');
    const adminViews = ['admin-dashboard', 'products-admin', 'categories-admin', 'category-create', 'category-edit', 'suppliers-admin', 'supplier-create', 'supplier-edit', 'product-create', 'product-edit', 'stock', 'templates', 'expeditions', 'expedition-create', 'expedition-edit', 'cash-accounts', 'cash-account-create', 'cash-account-edit', 'bank-accounts', 'bank-account-create', 'bank-account-edit', 'transactions', 'transaction-create', 'journal', 'income-statement', 'trial-balance', 'vendor-aging', 'profit-report', 'procurement-pos', 'procurement-po-create', 'procurement-po-detail', 'procurement-grn', 'procurement-grn-detail', 'procurement-bills', 'procurement-bill-detail', 'size-charts-admin', 'size-chart-create', 'size-chart-edit'];
    if (['profile', 'cart', 'checkout'].includes(currentView) || adminViews.includes(currentView)) {
      setCurrentView('catalog');
      window.history.pushState(null, '', '/');
    }
  };

  // Sync / validate user profile from live backend on mount
  useEffect(() => {
    authService.getProfile()
      .then((liveUser) => {
        if (liveUser) {
          handleUpdateUser(liveUser);
        }
      })
      .catch(() => {
        // backend offline or session expired
      });
  }, []);

  // Sinkronisasi selectedProduct ke localStorage
  useEffect(() => {
    try {
      if (selectedProduct?.id) {
        localStorage.setItem('tusko_selected_product_id', String(selectedProduct.id));
      } else {
        localStorage.removeItem('tusko_selected_product_id');
      }
    } catch {
      // ignore
    }
  }, [selectedProduct]);

  // Sinkronisasi status tampilan (currentView) ke URL path / hash & localStorage
  useEffect(() => {
    try {
      localStorage.setItem('tusko_current_view', currentView);
    } catch {
      // ignore
    }

    if (currentView === 'admin-dashboard') {
      if (window.location.pathname !== '/admin/dashboard') {
        window.history.pushState(null, '', '/admin/dashboard');
      }
    } else if (currentView === 'products-admin') {
      if (window.location.pathname !== '/admin/products') {
        window.history.pushState(null, '', '/admin/products');
      }
    } else if (currentView === 'categories-admin') {
      if (window.location.pathname !== '/admin/categories') {
        window.history.pushState(null, '', '/admin/categories');
      }
    } else if (currentView === 'category-create') {
      if (window.location.pathname !== '/admin/categories/create') {
        window.history.pushState(null, '', '/admin/categories/create');
      }
    } else if (currentView === 'size-charts-admin') {
      if (window.location.pathname !== '/admin/size-chart') {
        window.history.pushState(null, '', '/admin/size-chart');
      }
    } else if (currentView === 'size-chart-create') {
      if (window.location.pathname !== '/admin/size-chart/create') {
        window.history.pushState(null, '', '/admin/size-chart/create');
      }
    } else if (currentView === 'size-chart-edit') {
      if (window.location.pathname !== '/admin/size-chart') {
        window.history.pushState(null, '', '/admin/size-chart');
      }
    } else if (currentView === 'suppliers-admin') {
      if (window.location.pathname !== '/admin/suppliers') {
        window.history.pushState(null, '', '/admin/suppliers');
      }
    } else if (currentView === 'supplier-create') {
      if (window.location.pathname !== '/admin/suppliers/create') {
        window.history.pushState(null, '', '/admin/suppliers/create');
      }
    } else if (currentView === 'vouchers-admin') {
      if (window.location.pathname !== '/admin/vouchers') {
        window.history.pushState(null, '', '/admin/vouchers');
      }
    } else if (currentView === 'voucher-create') {
      if (window.location.pathname !== '/admin/vouchers/create') {
        window.history.pushState(null, '', '/admin/vouchers/create');
      }
    } else if (currentView === 'stock') {
      if (window.location.pathname !== '/admin/stock') {
        window.history.pushState(null, '', '/admin/stock');
      }
    } else if (currentView === 'stock-opname') {
      if (window.location.pathname !== '/admin/stock-opname') {
        window.history.pushState(null, '', '/admin/stock-opname');
      }
    } else if (currentView === 'stock-opname-create') {
      if (window.location.pathname !== '/admin/stock-opname/create') {
        window.history.pushState(null, '', '/admin/stock-opname/create');
      }
    } else if (currentView === 'stock-opname-detail') {
      const opnameParam = editingOpname?.opname_number || editingOpname?.id;
      const targetPath = opnameParam ? `/admin/stock-opname/${opnameParam}` : '/admin/stock-opname';
      if (window.location.pathname !== targetPath) {
        window.history.pushState(null, '', targetPath);
      }
    } else if (currentView === 'procurement-pos' || currentView === 'procurement') {
      if (window.location.pathname !== '/admin/procurement/pos' && window.location.pathname !== '/admin/procurement') {
        window.history.pushState(null, '', '/admin/procurement/pos');
      }
    } else if (currentView === 'procurement-po-create') {
      if (window.location.pathname !== '/admin/procurement/pos/create') {
        window.history.pushState(null, '', '/admin/procurement/pos/create');
      }
    } else if (currentView === 'procurement-po-detail') {
      const urlPoParam = window.location.pathname.startsWith('/admin/procurement/pos/') && window.location.pathname !== '/admin/procurement/pos/create'
        ? window.location.pathname.replace('/admin/procurement/pos/', '')
        : '';
      const poParam = selectedPoForDetail?.po_number || selectedPoForDetail?.id || urlPoParam;
      const targetPath = poParam ? `/admin/procurement/pos/${poParam}` : '/admin/procurement/pos';
      if (window.location.pathname !== targetPath) {
        window.history.pushState(null, '', targetPath);
      }
    } else if (currentView === 'procurement-grn') {
      if (window.location.pathname !== '/admin/procurement/grn') {
        window.history.pushState(null, '', '/admin/procurement/grn');
      }
    } else if (currentView === 'procurement-grn-detail') {
      if (window.location.pathname !== '/admin/procurement/grn/detail') {
        window.history.pushState(null, '', '/admin/procurement/grn/detail');
      }
    } else if (currentView === 'procurement-bills') {
      if (window.location.pathname !== '/admin/procurement/bills') {
        window.history.pushState(null, '', '/admin/procurement/bills');
      }
    } else if (currentView === 'procurement-bill-detail') {
      if (window.location.pathname !== '/admin/procurement/bills/detail') {
        window.history.pushState(null, '', '/admin/procurement/bills/detail');
      }
    } else if (currentView === 'orders' && currentUser?.role === 'admin') {
      if (window.location.pathname !== '/admin/orders') {
        window.history.pushState(null, '', '/admin/orders');
      }
    } else if (currentView === 'cash-accounts' && currentUser?.role === 'admin') {
      if (window.location.pathname !== '/admin/cash-accounts') {
        window.history.pushState(null, '', '/admin/cash-accounts');
      }
    } else if (currentView === 'cash-account-create') {
      if (window.location.pathname !== '/admin/cash-accounts/create') {
        window.history.pushState(null, '', '/admin/cash-accounts/create');
      }
    } else if (currentView === 'cash-account-edit') {
      const target = editingCashAccountId ? `/admin/cash-accounts/${editingCashAccountId}/edit` : '/admin/cash-accounts';
      if (window.location.pathname !== target) {
        window.history.pushState(null, '', target);
      }
    } else if (currentView === 'bank-accounts' && currentUser?.role === 'admin') {
      if (window.location.pathname !== '/admin/bank-accounts') {
        window.history.pushState(null, '', '/admin/bank-accounts');
      }
    } else if (currentView === 'bank-account-create') {
      if (window.location.pathname !== '/admin/bank-accounts/create') {
        window.history.pushState(null, '', '/admin/bank-accounts/create');
      }
    } else if (currentView === 'bank-account-edit') {
      const target = editingBankAccountId ? `/admin/bank-accounts/${editingBankAccountId}/edit` : '/admin/bank-accounts';
      if (window.location.pathname !== target) {
        window.history.pushState(null, '', target);
      }
    } else if (currentView === 'transactions' && currentUser?.role === 'admin') {
      if (window.location.pathname !== '/admin/transactions') {
        window.history.pushState(null, '', '/admin/transactions');
      }
    } else if (currentView === 'transaction-create') {
      if (window.location.pathname !== '/admin/transactions/create') {
        window.history.pushState(null, '', '/admin/transactions/create');
      }
    } else if (currentView === 'journal') {
      if (window.location.pathname !== '/admin/journal') {
        window.history.pushState(null, '', '/admin/journal');
      }
    } else if (currentView === 'income-statement') {
      if (window.location.pathname !== '/admin/reports/income-statement') {
        window.history.pushState(null, '', '/admin/reports/income-statement');
      }
    } else if (currentView === 'trial-balance') {
      if (window.location.pathname !== '/admin/reports/trial-balance') {
        window.history.pushState(null, '', '/admin/reports/trial-balance');
      }
    } else if (currentView === 'vendor-aging') {
      if (window.location.pathname !== '/admin/reports/vendor-aging') {
        window.history.pushState(null, '', '/admin/reports/vendor-aging');
      }
    } else if (currentView === 'profit-report') {
      if (window.location.pathname !== '/admin/reports/profit') {
        window.history.pushState(null, '', '/admin/reports/profit');
      }
    } else if (currentView === 'expeditions') {
      if (window.location.pathname !== '/admin/expeditions') {
        window.history.pushState(null, '', '/admin/expeditions');
      }
    } else if (currentView === 'expedition-create') {
      if (window.location.pathname !== '/admin/expeditions/create') {
        window.history.pushState(null, '', '/admin/expeditions/create');
      }
    } else if (currentView === 'templates') {
      if (window.location.pathname !== '/admin/templates') {
        window.history.pushState(null, '', '/admin/templates');
      }
    } else if (currentView === 'settings' && currentUser?.role === 'admin') {
      if (window.location.pathname !== '/admin/settings') {
        window.history.pushState(null, '', '/admin/settings');
      }
    } else if (currentView === 'product-create') {
      if (window.location.pathname !== '/admin/products/create') {
        window.history.pushState(null, '', '/admin/products/create');
      }
    } else if (currentView === 'forgot-password') {
      if (window.location.pathname !== '/forgot-password') {
        window.history.pushState(null, '', '/forgot-password');
      }
    } else if (currentView === 'reset-password') {
      if (window.location.pathname !== '/reset-password') {
        window.history.pushState(null, '', '/reset-password' + window.location.search);
      }
    } else if (currentView === 'email-verified') {
      if (window.location.pathname !== '/email-verified') {
        window.history.pushState(null, '', '/email-verified' + window.location.search);
      }
    } else if (currentView === 'cart') {
      if (window.location.pathname !== '/cart') {
        window.history.pushState(null, '', '/cart');
      }
    } else if (currentView === 'checkout') {
      if (window.location.pathname !== '/checkout') {
        window.history.pushState(null, '', '/checkout');
      }
    } else if (currentView === 'my-orders') {
      if (window.location.pathname !== '/orders') {
        window.history.pushState(null, '', '/orders');
      }
    } else if (currentView === 'my-order-detail') {
      if (window.location.pathname !== '/orders/detail') {
        window.history.pushState(null, '', '/orders/detail');
      }
    } else if (currentView === 'catalog') {
      if (window.location.pathname !== '/' || window.location.hash) {
        window.history.pushState(null, '', '/' + window.location.search);
      }
    } else if (currentView === 'detail') {
      const prodParam = selectedProduct?.id || getProductParamFromUrl();
      const targetHash = prodParam ? `#/detail?id=${prodParam}` : '#/detail';
      if (window.location.hash !== targetHash) {
        window.history.pushState(null, '', targetHash);
      }
    } else {
      const targetHash = `#/${currentView}`;
      if (window.location.hash !== targetHash) {
        window.history.pushState(null, '', targetHash);
      }
    }
  }, [currentView, currentUser, editingCashAccountId, editingBankAccountId]);

  // Listener navigasi riwayat browser (Back/Forward) via popstate dan hashchange
  useEffect(() => {
    const handleLocationChange = () => {
      const detectedView = getViewFromPathOrHash();
      if (detectedView && VALID_VIEWS.includes(detectedView)) {
        setCurrentView(detectedView);
      }
    };

    window.addEventListener('popstate', handleLocationChange);
    window.addEventListener('hashchange', handleLocationChange);
    return () => {
      window.removeEventListener('popstate', handleLocationChange);
      window.removeEventListener('hashchange', handleLocationChange);
    };
  }, []);

  // Scroll to top when view changes
  useEffect(() => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }, [currentView, selectedProduct]);

  // T05.5: keranjang dapat diakses TAMU (tanpa login) — backend `auth.optional` siap.

  // Total quantity in cart
  const cartItemCount = useMemo(() => {
    return cart.reduce((total, item) => total + item.quantity, 0);
  }, [cart]);

  // Cek apakah halaman saat ini adalah bagian dari Admin Panel
  const isAdminView = useMemo(() => {
    if (ADMIN_CORE_VIEWS.includes(currentView)) return true;
    if (currentUser?.role === 'admin' && (currentView === 'orders' || currentView === 'order-detail')) return true;
    return false;
  }, [currentView, currentUser]);

  // Restore halaman detail Stock Opname dari URL saat reload (mis. /admin/stock-opname/OPN-...).
  useEffect(() => {
    if (currentView !== 'stock-opname-detail' || editingOpname) return;
    const match = window.location.pathname.match(/^\/admin\/stock-opname\/(.+)$/);
    const id = match ? decodeURIComponent(match[1]) : null;
    if (!id || id === 'create') {
      setCurrentView('stock-opname');
      return;
    }
    stockOpnameService.getOpname(id)
      .then((data) => {
        if (data && data.id) setEditingOpname(data);
        else setCurrentView('stock-opname');
      })
      .catch(() => setCurrentView('stock-opname'));
  }, [currentView, editingOpname]);

  // Restore/Hydrate halaman detail produk saat reload (mis. #/detail?id=...)
  const [isLoadingProductDetail, setIsLoadingProductDetail] = useState(false);
  useEffect(() => {
    if (currentView !== 'detail') return;
    const prodParam = getProductParamFromUrl() || (selectedProduct?.id ? String(selectedProduct.id) : null) || (() => {
      try {
        return localStorage.getItem('tusko_selected_product_id');
      } catch {
        return null;
      }
    })();

    if (!prodParam) {
      setCurrentView('catalog');
      return;
    }

    if (selectedProduct && (String(selectedProduct.id) === String(prodParam) || selectedProduct.slug === prodParam)) {
      return;
    }

    const localMatch = products.find(p => String(p.id) === String(prodParam) || p.slug === prodParam);
    if (localMatch) {
      setSelectedProduct(localMatch);
      return;
    }

    setIsLoadingProductDetail(true);
    productService.getProduct(prodParam)
      .then((data) => {
        if (data && (data.id || data.name)) {
          setSelectedProduct(data);
        } else {
          showToast('Produk tidak ditemukan atau telah dihapus.', { type: 'error' });
          setCurrentView('catalog');
        }
      })
      .catch((err) => {
        console.warn('Gagal memuat detail produk:', err);
        showToast('Gagal memuat detail produk.', { type: 'error' });
        setCurrentView('catalog');
      })
      .finally(() => {
        setIsLoadingProductDetail(false);
      });
  }, [currentView, products]);

  // Unique locations from product catalog
  const uniqueLocations = useMemo(() => {
    const locs = Array.from(new Set(products.map((p) => p.location))).filter(Boolean);
    return locs.sort();
  }, [products]);

  // Product counts per category
  const productCountsByCategory = useMemo(() => {
    const counts = {};
    products.forEach((p) => {
      counts[p.category_id] = (counts[p.category_id] || 0) + 1;
    });
    return counts;
  }, [products]);

  // Count active filters for badge
  const activeFiltersCount = useMemo(() => {
    let count = 0;
    if (selectedCategoryId !== null) count++;
    if (minPrice !== '') count++;
    if (maxPrice !== '') count++;
    if (onlyOfficial) count++;
    if (onlyFreeShipping) count++;
    if (onlyDiscount) count++;
    if (minRating > 0) count++;
    if (selectedLocation !== '') count++;
    return count;
  }, [
    selectedCategoryId,
    minPrice,
    maxPrice,
    onlyOfficial,
    onlyFreeShipping,
    onlyDiscount,
    minRating,
    selectedLocation
  ]);

  // Selected category object
  const activeCategory = useMemo(() => {
    return categories.find((c) => c.id === selectedCategoryId);
  }, [selectedCategoryId]);

  // Reset all filters
  const handleResetFilters = () => {
    setSelectedCategoryId(null);
    setMinPrice('');
    setMaxPrice('');
    setOnlyOfficial(false);
    setOnlyFreeShipping(false);
    setOnlyDiscount(false);
    setMinRating(0);
    setSelectedLocation('');
  };

  // Clear single active filter
  const handleClearSingleFilter = (filterKey) => {
    switch (filterKey) {
      case 'category':
        setSelectedCategoryId(null);
        break;
      case 'onlyOfficial':
        setOnlyOfficial(false);
        break;
      case 'onlyFreeShipping':
        setOnlyFreeShipping(false);
        break;
      case 'onlyDiscount':
        setOnlyDiscount(false);
        break;
      case 'price':
        setMinPrice('');
        setMaxPrice('');
        break;
      case 'minRating':
        setMinRating(0);
        break;
      case 'location':
        setSelectedLocation('');
        break;
      default:
        break;
    }
  };

  // Price change handler
  const handlePriceChange = (type, val) => {
    if (type === 'min') setMinPrice(val);
    if (type === 'max') setMaxPrice(val);
  };

  // Filter & sort logic
  const filteredProducts = useMemo(() => {
    // Hanya produk yang aktif yang tampil di etalase publik pembeli
    let result = products.filter((p) => p.status === 'active' || (p.status !== 'inactive' && p.active !== false));

    // Filter by category (supports primary category, category_ids array, and categories relationship)
    if (selectedCategoryId) {
      result = result.filter((p) => {
        if (p.category_id === selectedCategoryId) return true;
        if (Array.isArray(p.category_ids) && p.category_ids.some(id => Number(id) === Number(selectedCategoryId))) return true;
        if (Array.isArray(p.categories) && p.categories.some(c => Number(c.id) === Number(selectedCategoryId))) return true;
        return false;
      });
    }

    // Filter by search query
    if (searchQuery.trim()) {
      const query = searchQuery.toLowerCase();
      result = result.filter(
        (p) =>
          (p.name || '').toLowerCase().includes(query) ||
          (p.description || '').toLowerCase().includes(query) ||
          (p.location || '').toLowerCase().includes(query) ||
          (p.seller_name && p.seller_name.toLowerCase().includes(query))
      );
    }

    // Filter by min price
    if (minPrice !== '' && !isNaN(Number(minPrice))) {
      result = result.filter((p) => p.price >= Number(minPrice));
    }

    // Filter by max price
    if (maxPrice !== '' && !isNaN(Number(maxPrice))) {
      result = result.filter((p) => p.price <= Number(maxPrice));
    }

    // Filter by Official Store
    if (onlyOfficial) {
      result = result.filter((p) => p.is_official);
    }

    // Filter by Free Shipping
    if (onlyFreeShipping) {
      result = result.filter((p) => p.free_shipping);
    }

    // Filter by Discount
    if (onlyDiscount) {
      result = result.filter((p) => p.discount_percentage > 0);
    }

    // Filter by Rating
    if (minRating > 0) {
      result = result.filter((p) => p.rating >= minRating);
    }

    // Filter by Location
    if (selectedLocation) {
      result = result.filter((p) => p.location === selectedLocation);
    }

    // Sort
    if (sortBy === 'price_low') {
      result.sort((a, b) => a.price - b.price);
    } else if (sortBy === 'price_high') {
      result.sort((a, b) => b.price - a.price);
    } else if (sortBy === 'rating') {
      result.sort((a, b) => b.rating - a.rating);
    } else if (sortBy === 'latest') {
      result.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
    }

    return result;
  }, [
    products, 
    selectedCategoryId, 
    searchQuery, 
    minPrice, 
    maxPrice, 
    onlyOfficial, 
    onlyFreeShipping, 
    onlyDiscount, 
    minRating, 
    selectedLocation, 
    sortBy
  ]);

  // Safe cart opener (T05.5: tamu diizinkan membuka keranjang)
  const handleOpenCart = () => {
    setCurrentView('cart');
  };

  // Cart operations (API-backed)
  const handleAddToCart = async (product, quantity = 1, notes = '') => {
    try {
      await cartService.addItem({
        productId: product.id,
        productVariantId: product.selected_variant?.id || null,
        quantity,
        notes,
      });
      await refreshCart();

      const variantLabel = product.variant_name ? ` [${product.variant_name}]` : '';
      showToast(`"${product.name.slice(0, 18)}..."${variantLabel} (${quantity}x) masuk keranjang!`, { showCart: true });
      return true;
    } catch (err) {
      showToast(err.message || 'Gagal menambahkan produk ke keranjang.', { type: 'error' });
      return false;
    }
  };

  const handleBuyNow = async (product, quantity = 1, notes = '') => {
    const added = await handleAddToCart(product, quantity, notes);
    if (added) {
      setCurrentView('cart');
    }
  };

  const handleUpdateQuantity = async (itemId, newQuantity) => {
    if (newQuantity <= 0) {
      await handleRemoveCartItem(itemId);
      return;
    }

    try {
      await cartService.updateItem(itemId, { quantity: newQuantity });
      await refreshCart();
    } catch (err) {
      showToast(err.message || 'Gagal memperbarui jumlah barang.', { type: 'error' });
      await refreshCart();
    }
  };

  const handleRemoveCartItem = async (itemId) => {
    try {
      await cartService.removeItem(itemId);
      await refreshCart();
      showToast('Item berhasil dihapus dari keranjang.');
    } catch (err) {
      showToast(err.message || 'Gagal menghapus item dari keranjang.', { type: 'error' });
    }
  };

  const handleClearCart = async () => {
    try {
      await cartService.clearCart();
      await refreshCart();
      showToast('Semua item di keranjang berhasil dikosongkan.');
    } catch (err) {
      showToast(err.message || 'Gagal mengosongkan keranjang.', { type: 'error' });
    }
  };

  const handleSelectProduct = (product) => {
    setSelectedProduct(product);
    setCurrentView('detail');
  };

  const handleSelectCategory = (catId) => {
    setSelectedCategoryId(catId);
    if (currentView !== 'catalog') {
      setCurrentView('catalog');
    }
  };

  const handleSearchChange = (query) => {
    setSearchQuery(query);
    if (currentView !== 'catalog' && query.trim() !== '') {
      setCurrentView('catalog');
    }
  };

  const handleResetHome = () => {
    setSelectedProduct(null);
    setCurrentView('catalog');
    handleResetFilters();
    setSearchQuery('');
  };

  const handleUpdateOrderStatus = async (orderId, newStatus, additionalData = {}) => {
    setOrders((prev) =>
      prev.map((o) => {
        if (o.id === orderId || (o.order_number && o.order_number === orderId)) {
          const updated = {
            ...o,
            status: newStatus,
            payment_status: ['completed', 'processing', 'shipped'].includes(newStatus)
              ? 'paid'
              : (newStatus === 'cancelled' ? 'cancelled' : o.payment_status),
            notes: additionalData.notes || o.notes,
          };
          if (additionalData.tracking_number) {
            updated.expedition = {
              ...(updated.expedition || {}),
              tracking_number: additionalData.tracking_number,
            };
            updated.tracking_number = additionalData.tracking_number;
          }
          if (additionalData.cancel_reason) {
            updated.cancel_reason = additionalData.cancel_reason;
            updated.notes = (updated.notes ? updated.notes + ' | ' : '') + 'Alasan: ' + additionalData.cancel_reason;
          }
          return updated;
        }
        return o;
      })
    );

    if (selectedOrderForDetail && (selectedOrderForDetail.id === orderId || selectedOrderForDetail.order_number === orderId)) {
      setSelectedOrderForDetail((prev) => ({
        ...prev,
        status: newStatus,
        payment_status: ['completed', 'processing', 'shipped'].includes(newStatus)
          ? 'paid'
          : (newStatus === 'cancelled' ? 'cancelled' : prev.payment_status),
        ...(additionalData.tracking_number ? { tracking_number: additionalData.tracking_number } : {}),
      }));
    }

    // T09.3: kirim perubahan status ke server + refresh tabel (server-side store).
    try {
      await orderService.updateOrderStatus(orderId, {
        status: newStatus,
        tracking_number: additionalData.tracking_number,
        cancellation_reason: additionalData.cancel_reason,
        notes: additionalData.notes,
      });
      useOrderTableStore.getState().fetchData();
      showToast(`Status pesanan berhasil diubah menjadi: ${String(newStatus).toUpperCase()}`);
    } catch (err) {
      showToast(err?.message || 'Gagal memperbarui status pesanan.', { type: 'error' });
    }
  };

  // T09.4: batalkan pesanan via API + refresh tabel (single & bulk).
  const handleCancelOrder = async (order) => {
    const id = order?.id || order?.order_number || order?.invoice_number;
    if (!id) return;

    try {
      await orderService.updateOrderStatus(id, {
        status: 'cancelled',
        cancellation_reason: 'Dibatalkan dari panel admin',
      });

      setOrders((prev) =>
        prev.map((o) =>
          (o.id === order.id || (o.order_number && o.order_number === order.order_number))
            ? { ...o, status: 'cancelled', payment_status: 'cancelled' }
            : o
        )
      );

      setSelectedOrderForDetail((prev) =>
        prev && (prev.id === order.id || prev.order_number === order.order_number)
          ? { ...prev, status: 'cancelled', payment_status: 'cancelled' }
          : prev
      );

      useOrderTableStore.getState().fetchData();
      showToast(`Pesanan ${order.order_number || order.invoice_number} berhasil dibatalkan.`);
    } catch (err) {
      showToast(err?.message || 'Gagal membatalkan pesanan.', { type: 'error' });
    }
  };

  const handleAuthSuccess = async (user, successPrefix = 'Berhasil masuk') => {
    handleUpdateUser(user);
    showToast(`${successPrefix} sebagai ${user.name} (${user.role === 'admin' ? '🛡️ Super Admin' : 'Member'})`);

    if (pendingCartAction) {
      const action = pendingCartAction;
      setPendingCartAction(null);

      if (action.type === 'add_to_cart') {
        const prod = action.product;
        const qty = action.quantity || 1;
        const nts = action.notes || '';

        try {
          await cartService.addItem({
            productId: prod.id,
            productVariantId: prod.selected_variant?.id || null,
            quantity: qty,
            notes: nts,
          });
          await refreshCart();
        } catch {
          // abaikan; toast error ditangani pemanggil
        }

        const variantLabel = prod.variant_name ? ` [${prod.variant_name}]` : '';
        setTimeout(() => {
          showToast(`"${prod.name.slice(0, 18)}..."${variantLabel} (${qty}x) berhasil masuk keranjang!`, { showCart: true });
        }, 400);

        if (action.returnView === 'detail' && selectedProduct) {
          setCurrentView('detail');
        } else {
          setCurrentView('cart');
        }
        return;
      }

      if (action.type === 'buy_now') {
        const prod = action.product;
        const qty = action.quantity || 1;
        const nts = action.notes || '';

        try {
          await cartService.addItem({
            productId: prod.id,
            productVariantId: prod.selected_variant?.id || null,
            quantity: qty,
            notes: nts,
          });
          await refreshCart();
        } catch {
          // abaikan
        }

        setCurrentView('cart');
        return;
      }

      if (action.type === 'open_cart') {
        setCurrentView('cart');
        return;
      }
    }

    // Jika akun adalah admin, alihkan langsung ke dashboard admin.
    if (user?.role === 'admin') {
      setPendingCartAction(null);
      setCurrentView('admin-dashboard');
      window.history.pushState(null, '', '/admin/dashboard');
      return;
    }

    setCurrentView('catalog');
  };

  if (currentView === 'login') {
    return (
      <LoginPage
        onLoginSuccess={(user) => handleAuthSuccess(user, 'Berhasil masuk')}
        onNavigateRegister={() => setCurrentView('register')}
        onNavigateForgotPassword={() => setCurrentView('forgot-password')}
        onNavigateLegal={(key) => setCurrentView(key)}
        onBackToHome={() => {
          const returnView = pendingCartAction?.returnView || 'catalog';
          setPendingCartAction(null);
          setCurrentView(returnView);
        }}
      />
    );
  }

  if (currentView === 'auth-callback') {
    return (
      <AuthCallbackPage
        onLoginSuccess={(user) => handleAuthSuccess(user, 'Berhasil masuk dengan Google')}
        onNavigateLogin={() => setCurrentView('login')}
      />
    );
  }

  // T42: halaman legal/informasi storefront (konten dinamis dari Settings Hub).
  if (['about', 'contact', 'terms', 'privacy', 'refund', 'shipping', 'faq'].includes(currentView)) {
    return (
      <LegalPage
        docKey={currentView}
        storeProfile={storeProfile}
        onBackToHome={() => setCurrentView('catalog')}
      />
    );
  }

  if (currentView === 'register') {
    return (
      <RegisterPage
        onRegisterSuccess={(user) => handleAuthSuccess(user, 'Selamat datang')}
        onNavigateLogin={() => setCurrentView('login')}
        onNavigateLegal={(key) => setCurrentView(key)}
        onBackToHome={() => {
          const returnView = pendingCartAction?.returnView || 'catalog';
          setPendingCartAction(null);
          setCurrentView(returnView);
        }}
      />
    );
  }

  if (currentView === 'forgot-password') {
    return (
      <ForgotPasswordPage
        onNavigateLogin={() => setCurrentView('login')}
        onBackToHome={() => {
          const returnView = pendingCartAction?.returnView || 'catalog';
          setPendingCartAction(null);
          setCurrentView(returnView);
        }}
      />
    );
  }

  if (currentView === 'reset-password') {
    return (
      <ResetPasswordPage
        onNavigateLogin={() => setCurrentView('login')}
        onBackToHome={() => {
          const returnView = pendingCartAction?.returnView || 'catalog';
          setPendingCartAction(null);
          setCurrentView(returnView);
        }}
      />
    );
  }

  if (currentView === 'email-verified') {
    return (
      <EmailVerifiedPage
        onNavigateLogin={() => setCurrentView('login')}
        onBackToHome={() => setCurrentView('catalog')}
      />
    );
  }

  return (
    <div className={`min-h-screen flex flex-col ${currentView === 'catalog' || currentView === 'detail' ? 'bg-white' : 'bg-[#f5f6f8]'}`}>
      {/* Toast Notification */}
      {toastMessage && (
        <div className={`fixed top-20 right-6 z-[200] max-w-[calc(100vw-3rem)] sm:max-w-md text-white border px-4 py-3 rounded-none shadow-2xl flex items-start gap-3 text-xs sm:text-sm animate-in fade-in slide-in-from-top-4 duration-150 ${
          toastMessage.type === 'error'
            ? 'bg-red-950/95 border-red-700 text-red-100'
            : 'bg-neutral-900/95 border-neutral-700 text-white'
        }`}>
          {toastMessage.type === 'error' ? (
            <AlertCircle size={18} className="text-red-400 shrink-0 mt-0.5" />
          ) : (
            <CheckCircle2 size={18} className="text-amber-400 shrink-0 mt-0.5" />
          )}
          <span className="font-semibold whitespace-normal break-words">{toastMessage.message || toastMessage}</span>
          {toastMessage.showCart && (
            <button
              type="button"
              onClick={() => {
                handleOpenCart();
                setToastMessage(null);
              }}
              className="ml-2 px-3 py-1.5 bg-amber-500 hover:bg-amber-400 text-neutral-950 font-black uppercase text-xs rounded-none transition-colors cursor-pointer shrink-0 tracking-wider"
            >
              Lihat Keranjang
            </button>
          )}
          <button
            type="button"
            onClick={() => setToastMessage(null)}
            className="ml-1 p-0.5 text-neutral-400 hover:text-white rounded-none cursor-pointer shrink-0 transition-colors"
            title="Tutup Notifikasi"
          >
            <X size={14} />
          </button>
        </div>
      )}

      {/* Navigation Header: Hanya ditampilkan di storefront, disembunyikan di Panel Admin */}
      {!isAdminView && (
        <Navbar
          cartCount={cartItemCount}
          searchQuery={searchQuery}
          onSearchChange={handleSearchChange}
          selectedCategory={selectedCategoryId}
          onSelectCategory={handleSelectCategory}
          navCategories={navCategories}
          onNavigateCategory={(cat) => {
            setSearchQuery('');
            setSelectedCategoryId(cat?.id ?? null);
          }}
          storefrontContent={storefrontContent}
          products={products}
          onSelectProduct={handleSelectProduct}
          onResetHome={handleResetHome}
          onOpenCart={handleOpenCart}
          onOpenOrders={() => setCurrentView(currentUser?.role === 'admin' ? 'orders' : 'my-orders')}
          onOpenTransactions={() => setCurrentView('transactions')}
          onOpenProductsAdmin={() => setCurrentView('products-admin')}
          onOpenStock={() => setCurrentView('stock')}
          onOpenTemplates={() => setCurrentView('templates')}
          onOpenExpeditions={() => setCurrentView('expeditions')}
          onOpenAdminPanel={() => {
            setCurrentView('admin-dashboard');
            window.history.pushState(null, '', '/admin/dashboard');
          }}
          isAdmin={authIsAdmin}
          currentUser={currentUser}
          onOpenLogin={() => setCurrentView('login')}
          onOpenRegister={() => setCurrentView('register')}
          onOpenProfile={() => setCurrentView('profile')}
          onLogout={handleLogout}
          onSwitchUser={handleSwitchUser}
          storefrontMenus={authStorefrontMenus}
          onNavigateStorefrontMenu={(menu) => {
            const view = menu?.view_key;
            if (!view) return;
            if (view === 'catalog') handleResetHome();
            else if (view === 'cart') handleOpenCart();
            else setCurrentView(view);
          }}
        />
      )}

      {/* Banner verifikasi email: hanya storefront untuk akun yang belum terverifikasi */}
      {!isAdminView && currentUser && !currentUser.email_verified_at && (
        <div className="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
          <EmailVerificationBanner user={currentUser} onShowToast={showToast} />
        </div>
      )}

      {/* Main Layout Area: Di Admin Panel, tata letak flex-row dengan navigasi di sebelah KIRI */}
      <div className={`flex-1 flex ${isAdminView ? 'flex-col lg:flex-row' : 'flex-col'} w-full min-w-0`}>
        {/* Navigasi Panel Admin di Sebelah KIRI */}
        {isAdminView && (
          <AdminSidebar
            currentView={currentView}
            onNavigate={(view) => setCurrentView(view)}
            currentUser={currentUser}
            onLogout={handleLogout}
            onBackToStore={() => setCurrentView('catalog')}
            orderCount={orders.length}
            lowStockCount={products.filter(p => p.stock <= (p.stock_minimum || 5)).length}
          />
        )}

        {/* Main View Area */}
        <main className={`flex-1 min-w-0 w-full ${
          isAdminView 
            ? 'px-4 sm:px-8 lg:px-10 py-6' 
            : (currentView === 'catalog' || currentView === 'detail' ? '' : 'w-full px-4 sm:px-8 lg:px-12 xl:px-16 py-6')
        }`}>
        {currentView === 'admin-dashboard' ? (
          <AdminDashboardPage
            products={products}
            orders={orders}
            transactions={transactions}
            onNavigate={(view) => setCurrentView(view)}
          />
        ) : currentView === 'product-edit' && editingProduct ? (
          <ProductEditForm
            product={editingProduct}
            categories={categories}
            products={products}
            onUpdateProduct={async (updatedProduct) => {
              try {
                await productService.updateProduct(updatedProduct.id, updatedProduct);
              } catch (err) {
                console.warn('API updateProduct error, continuing with local state:', err);
              }
              setProducts(prev => prev.map(item => item.id === updatedProduct.id ? updatedProduct : item));
              if (selectedProduct && selectedProduct.id === updatedProduct.id) {
                setSelectedProduct(updatedProduct);
              }
              useProductTableStore.getState().fetchData();
              showToast(`Produk "${updatedProduct.name}" berhasil diperbarui!`);
              setCurrentView('products-admin');
            }}
            onCancel={() => setCurrentView('products-admin')}
            onNavigateToCategories={() => setCurrentView('categories-admin')}
            onNavigateToSuppliers={() => setCurrentView('suppliers-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'product-create' ? (
          <ProductCreateForm
            categories={categories}
            products={products}
            onSaveProduct={async (newProduct) => {
              try {
                const created = await productService.createProduct(newProduct);
                if (created && created.id) {
                  newProduct = created;
                }
              } catch (err) {
                console.warn('API createProduct error, continuing with local state:', err);
              }
              setProducts(prev => [newProduct, ...prev]);
              useProductTableStore.getState().fetchData();
              showToast(`Produk "${newProduct.name}" berhasil ditambahkan!`);
              setCurrentView('products-admin');
            }}
            onCancel={() => setCurrentView('products-admin')}
            onNavigateToCategories={() => setCurrentView('categories-admin')}
            onNavigateToSuppliers={() => setCurrentView('suppliers-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'categories-admin' ? (
          <CategoryListPage
            categories={categories}
            products={products}
            onCategoriesChange={setCategories}
            onShowToast={showToast}
            onBackToShopping={() => setCurrentView('catalog')}
            onNavigateToProducts={() => setCurrentView('products-admin')}
            onNavigateToCreate={() => setCurrentView('category-create')}
            onNavigateToEdit={(cat) => {
              setEditingCategory(cat);
              setCurrentView('category-edit');
            }}
          />
        ) : currentView === 'category-create' ? (
          <CategoryCreatePage
            onNavigateBack={() => setCurrentView('categories-admin')}
            onShowToast={showToast}
            onCategoriesChange={setCategories}
          />
        ) : currentView === 'category-edit' ? (
          <CategoryEditPage
            category={editingCategory}
            onNavigateBack={() => setCurrentView('categories-admin')}
            onShowToast={showToast}
            onCategoriesChange={setCategories}
          />
        ) : currentView === 'size-charts-admin' ? (
          <SizeChartListPage
            onShowToast={showToast}
            onNavigateToCreate={() => setCurrentView('size-chart-create')}
            onNavigateToEdit={(id) => { setEditingSizeChartId(id); setCurrentView('size-chart-edit'); }}
          />
        ) : currentView === 'size-chart-create' ? (
          <SizeChartCreatePage
            onNavigateBack={() => setCurrentView('size-charts-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'size-chart-edit' ? (
          <SizeChartEditPage
            chartId={editingSizeChartId}
            onNavigateBack={() => setCurrentView('size-charts-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'products-admin' ? (
          <ProductListPage
            products={products}
            categories={categories}
            onAddNewProduct={() => {
              setCurrentView('product-create');
            }}
            onEditProduct={(p) => {
              setEditingProduct(p);
              setCurrentView('product-edit');
            }}
            onDeleteProduct={async (p) => {
              try {
                await productService.deleteProduct(p.id);
              } catch (err) {
                console.warn('API deleteProduct error, continuing with local state:', err);
              }
              setProducts(prev => prev.filter(item => item.id !== p.id));
              useProductTableStore.getState().fetchData();
              showToast(`Produk "${p.name}" berhasil dihapus.`);
            }}
            onToggleStatus={async (p) => {
              const currentActive = p.status === 'active' || p.active;
              const nextStatus = currentActive ? 'inactive' : 'active';
              try {
                await productService.toggleProductStatus(p.id);
              } catch (err) {
                console.warn('API toggleStatus error, continuing with local state:', err);
              }
              setProducts(prev => prev.map(item => item.id === p.id ? { ...item, status: nextStatus, active: !currentActive } : item));
              useProductTableStore.getState().fetchData();
              showToast(`Status "${p.name}" diubah menjadi ${!currentActive ? 'Aktif' : 'Nonaktif'}.`);
            }}
            onViewProductDetail={(p) => {
              setSelectedProduct(p);
              setCurrentView('detail');
            }}
            onBackToShopping={() => setCurrentView('catalog')}
            onCategoriesChange={setCategories}
            onNavigateToCategories={() => setCurrentView('categories-admin')}
            onOpenCategoryMaster={() => setCurrentView('categories-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'profile' ? (
          <ProfilePage
            currentUser={currentUser}
            onUpdateProfile={(updatedUser) => {
              handleUpdateUser(updatedUser);
              showToast('Profil akun berhasil diperbarui!');
            }}
            onBack={() => setCurrentView('catalog')}
            onShowToast={showToast}
          />
        ) : currentView === 'order-detail' ? (
          <OrderDetailPage
            order={selectedOrderForDetail}
            onBack={() => setCurrentView('orders')}
            onReviewProduct={(order, item) => {
              setReviewContext({
                order,
                product: { id: item.product_id || item.id, name: item.product_name || item.name },
                returnView: 'order-detail'
              });
              setCurrentView('review-create');
            }}
            onRequestReturn={(order) => {
              setReturnContext({ order, returnView: 'order-detail' });
              setCurrentView('return-request');
            }}
            onPayOrder={(order) => {
              setLastCompletedOrder(order);
              setCurrentView('order-success');
            }}
            onBuyAgain={(item) => {
              const foundProd = products.find(p => p.id === (item.product_id || item.id)) || item;
              handleBuyNow(foundProd, 1);
            }}
            onCancelOrder={handleCancelOrder}
            onCompleteOrder={(order) => {
              setOrders(prev => prev.map(o => 
                (o.id === order.id || (o.order_number && o.order_number === order.order_number))
                  ? { ...o, status: 'completed' } 
                  : o
              ));
              setSelectedOrderForDetail(prev => ({ ...prev, status: 'completed' }));
              setToastMessage(`Pesanan ${order.order_number || order.invoice_number} telah diselesaikan.`);
            }}
            onUpdateStatus={handleUpdateOrderStatus}
            onShowToast={showToast}
          />
        ) : currentView === 'my-orders' ? (
          <MyOrdersPage
            currentUser={currentUser}
            onOpenDetail={(order, opts = {}) => {
              setMyOrderRef(order?.order_number || order?.id || null);
              setMyOrderInitial(order || null);
              setMyOrderAutoPay(Boolean(opts.autoPay));
              setCurrentView('my-order-detail');
            }}
            onNavigateCatalog={() => setCurrentView('catalog')}
            onShowToast={showToast}
          />
        ) : currentView === 'my-order-detail' ? (
          <MyOrderDetailPage
            orderRef={myOrderRef}
            initialOrder={myOrderInitial}
            autoPay={myOrderAutoPay}
            onBack={() => setCurrentView('my-orders')}
            onShowToast={showToast}
          />
        ) : currentView === 'orders' ? (
          <OrderListPage
            orders={orders}
            onBackToShopping={() => setCurrentView('catalog')}
            onViewOrderDetail={(order) => {
              setSelectedOrderForDetail(order);
              setCurrentView('order-detail');
            }}
            onPayOrder={(order) => {
              setLastCompletedOrder(order);
              setCurrentView('order-success');
            }}
            onBuyAgain={(item) => {
              const foundProd = products.find(p => p.id === (item.product_id || item.id)) || item;
              handleBuyNow(foundProd, 1);
            }}
            onCancelOrder={handleCancelOrder}
            onCompleteOrder={(order) => {
              setOrders(prev => prev.map(o => 
                (o.id === order.id || (o.order_number && o.order_number === order.order_number))
                  ? { ...o, status: 'completed' } 
                  : o
              ));
              setToastMessage(`Pesanan ${order.order_number || order.invoice_number} telah diselesaikan.`);
            }}
            onUpdateStatus={handleUpdateOrderStatus}
            onShowToast={(msg) => {
              setToastMessage(msg);
              setTimeout(() => setToastMessage(null), 3000);
            }}
          />
        ) : currentView === 'cash-accounts' ? (
          <CashAccountsPage
            onShowToast={showToast}
            onNavigateToCreate={() => setCurrentView('cash-account-create')}
            onNavigateToEdit={(id) => {
              setEditingCashAccountId(id);
              setCurrentView('cash-account-edit');
            }}
            onNavigateToTransactions={() => setCurrentView('transactions')}
          />
        ) : currentView === 'cash-account-create' ? (
          <CashAccountCreatePage
            onNavigateBack={() => setCurrentView('cash-accounts')}
            onShowToast={showToast}
          />
        ) : currentView === 'cash-account-edit' ? (
          <CashAccountEditPage
            accountId={editingCashAccountId}
            onNavigateBack={() => {
              setEditingCashAccountId(null);
              setCurrentView('cash-accounts');
            }}
            onShowToast={showToast}
          />
        ) : currentView === 'bank-accounts' ? (
          <BankAccountsPage
            onShowToast={showToast}
            onNavigateToCreate={() => setCurrentView('bank-account-create')}
            onNavigateToEdit={(id) => {
              setEditingBankAccountId(id);
              setCurrentView('bank-account-edit');
            }}
            onNavigateToTransactions={() => setCurrentView('transactions')}
          />
        ) : currentView === 'bank-account-create' ? (
          <BankAccountCreatePage
            onNavigateBack={() => setCurrentView('bank-accounts')}
            onShowToast={showToast}
          />
        ) : currentView === 'bank-account-edit' ? (
          <BankAccountEditPage
            accountId={editingBankAccountId}
            onNavigateBack={() => {
              setEditingBankAccountId(null);
              setCurrentView('bank-accounts');
            }}
            onShowToast={showToast}
          />
        ) : currentView === 'chart-of-accounts' ? (
          <ChartOfAccountsPage
            onShowToast={showToast}
            onNavigateToCreate={() => setCurrentView('chart-of-account-create')}
            onNavigateToEdit={(id) => {
              setEditingCoaId(id);
              setCurrentView('chart-of-account-edit');
            }}
          />
        ) : currentView === 'chart-of-account-create' ? (
          <ChartOfAccountCreatePage
            onNavigateBack={() => setCurrentView('chart-of-accounts')}
            onShowToast={showToast}
          />
        ) : currentView === 'chart-of-account-edit' ? (
          <ChartOfAccountEditPage
            accountId={editingCoaId}
            onNavigateBack={() => {
              setEditingCoaId(null);
              setCurrentView('chart-of-accounts');
            }}
            onShowToast={showToast}
          />
        ) : currentView === 'banks' ? (
          <BanksPage
            onShowToast={showToast}
            onNavigateToCreate={() => setCurrentView('bank-create')}
            onNavigateToEdit={(id) => {
              setEditingBankId(id);
              setCurrentView('bank-edit');
            }}
          />
        ) : currentView === 'bank-create' ? (
          <BankCreatePage
            onNavigateBack={() => setCurrentView('banks')}
            onShowToast={showToast}
          />
        ) : currentView === 'bank-edit' ? (
          <BankEditPage
            bankId={editingBankId}
            onNavigateBack={() => {
              setEditingBankId(null);
              setCurrentView('banks');
            }}
            onShowToast={showToast}
          />
        ) : currentView === 'payment-methods' ? (
          <PaymentMethodsPage
            onShowToast={showToast}
            onNavigateToCreate={() => setCurrentView('payment-method-create')}
            onNavigateToEdit={(id) => {
              setEditingPaymentMethodId(id);
              setCurrentView('payment-method-edit');
            }}
          />
        ) : currentView === 'payment-method-create' ? (
          <PaymentMethodCreatePage
            onNavigateBack={() => setCurrentView('payment-methods')}
            onShowToast={showToast}
          />
        ) : currentView === 'payment-method-edit' ? (
          <PaymentMethodEditPage
            methodId={editingPaymentMethodId}
            onNavigateBack={() => {
              setEditingPaymentMethodId(null);
              setCurrentView('payment-methods');
            }}
            onShowToast={showToast}
          />
        ) : currentView === 'transactions' ? (
          <FinancialTransactionsPage
            transactions={transactions}
            onBackToShopping={() => setCurrentView('catalog')}
            onViewOrders={() => setCurrentView('orders')}
            onOpenStock={() => setCurrentView('stock')}
            onViewOrderDetail={(orderRef) => {
              const matchedOrder = orders.find(o => 
                o.id === orderRef.id || 
                (orderRef.order_number && (o.order_number === orderRef.order_number || o.invoice_number === orderRef.order_number))
              );
              if (matchedOrder) {
                setSelectedOrderForDetail(matchedOrder);
                setCurrentView('order-detail');
              } else {
                setCurrentView('orders');
              }
            }}
            onShowToast={(msg) => {
              setToastMessage(msg);
              setTimeout(() => setToastMessage(null), 3000);
            }}
            onNavigateToCreate={() => setCurrentView('transaction-create')}
          />
        ) : currentView === 'transaction-create' ? (
          <FinancialTransactionCreatePage
            onAddTransaction={(newTx) => {
              setTransactions(prev => [newTx, ...prev]);
            }}
            onNavigateBack={() => setCurrentView('transactions')}
            onShowToast={showToast}
          />
        ) : currentView === 'journal' ? (
          <JournalEntriesPage onShowToast={showToast} />
        ) : currentView === 'income-statement' ? (
          <IncomeStatementPage onShowToast={showToast} />
        ) : currentView === 'trial-balance' ? (
          <TrialBalancePage onShowToast={showToast} />
        ) : currentView === 'vendor-aging' ? (
          <VendorAgingPage onShowToast={showToast} />
        ) : currentView === 'profit-report' ? (
          <ProfitReportPage onShowToast={showToast} />
        ) : currentView === 'stock' ? (
          <StockManagementPage
            inventory={inventory}
            stockLogs={stockLogs}
            onBackToShopping={() => setCurrentView('catalog')}
            onViewOrders={() => setCurrentView('orders')}
            onViewTransactions={() => setCurrentView('transactions')}
            onShowToast={(msg) => {
              setToastMessage(msg);
              setTimeout(() => setToastMessage(null), 3000);
            }}
            onAddExpenseTransaction={(tx) => {
              const newFinancialTx = {
                id: Date.now(),
                transaction_number: `TRX/${new Date().getFullYear()}${String(new Date().getMonth() + 1).padStart(2, '0')}${String(new Date().getDate()).padStart(2, '0')}/EX-${Math.floor(1000 + Math.random() * 9000)}`,
                order_id: null,
                order_number: null,
                type: 'expense',
                category: tx.category || 'restock',
                category_label: tx.category_label || 'Pengadaan Stok Produk',
                amount: tx.amount,
                description: tx.description,
                payment_method: tx.payment_method || 'Kas Toko / Transfer',
                status: 'settled',
                created_at: new Date().toISOString(),
                customer_name: 'Gudang & Inventaris'
              };
              setTransactions(prev => [newFinancialTx, ...prev]);
              setToastMessage(`Pengadaan stok dicatat ke laporan keuangan (-${formatRupiah(tx.amount)})!`);
            }}
          />
        ) : currentView === 'suppliers-admin' ? (
          <SupplierListPage
            onShowToast={(msg) => {
              setToastMessage(msg);
              setTimeout(() => setToastMessage(null), 3000);
            }}
            onNavigateToPO={() => {
              setCurrentView('procurement-pos');
            }}
            onNavigateToCreate={() => setCurrentView('supplier-create')}
            onNavigateToEdit={(vendor) => {
              setEditingVendor(vendor);
              setCurrentView('supplier-edit');
            }}
          />
        ) : currentView === 'supplier-create' ? (
          <SupplierCreatePage
            onNavigateBack={() => setCurrentView('suppliers-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'supplier-edit' ? (
          <SupplierEditPage
            vendor={editingVendor}
            onNavigateBack={() => setCurrentView('suppliers-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'vouchers-admin' ? (
          <VoucherListPage
            onShowToast={showToast}
            onNavigateToCreate={() => setCurrentView('voucher-create')}
            onNavigateToEdit={(voucher) => {
              setEditingVoucher(voucher);
              setCurrentView('voucher-edit');
            }}
          />
        ) : currentView === 'voucher-create' ? (
          <VoucherCreatePage
            onNavigateBack={() => setCurrentView('vouchers-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'voucher-edit' ? (
          <VoucherEditPage
            voucher={editingVoucher}
            onNavigateBack={() => setCurrentView('vouchers-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'warehouses-admin' ? (
          <WarehouseListPage
            onShowToast={showToast}
            onNavigateToCreate={() => setCurrentView('warehouse-create')}
            onNavigateToEdit={(wh) => {
              setEditingWarehouse(wh);
              setCurrentView('warehouse-edit');
            }}
            onNavigateToStock={() => setCurrentView('stock')}
          />
        ) : currentView === 'warehouse-create' ? (
          <WarehouseCreatePage
            onNavigateBack={() => setCurrentView('warehouses-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'warehouse-edit' ? (
          <WarehouseEditPage
            warehouse={editingWarehouse}
            onNavigateBack={() => setCurrentView('warehouses-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'menus-admin' ? (
          <MenuListPage
            onShowToast={showToast}
            onNavigateToCreate={() => setCurrentView('menu-create')}
            onNavigateToEdit={(menu) => {
              setEditingMenu(menu);
              setCurrentView('menu-edit');
            }}
          />
        ) : currentView === 'menu-create' ? (
          <MenuCreatePage
            onNavigateBack={() => setCurrentView('menus-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'menu-edit' ? (
          <MenuEditPage
            menu={editingMenu}
            onNavigateBack={() => setCurrentView('menus-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'users-admin' ? (
          <UserListPage
            onShowToast={showToast}
            onNavigateToCreate={() => setCurrentView('user-create')}
            onNavigateToEdit={(user) => {
              setEditingUser(user);
              setCurrentView('user-edit');
            }}
            onNavigateToRoles={(user) => {
              setEditingUser(user);
              setCurrentView('user-roles');
            }}
          />
        ) : currentView === 'user-create' ? (
          <UserCreatePage
            onNavigateBack={() => setCurrentView('users-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'user-edit' ? (
          <UserEditPage
            user={editingUser}
            onNavigateBack={() => setCurrentView('users-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'user-roles' ? (
          <UserRoleAssignPage
            user={editingUser}
            onNavigateBack={() => setCurrentView('users-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'roles-admin' ? (
          <RoleListPage
            onShowToast={showToast}
            onNavigateToCreate={() => setCurrentView('role-create')}
            onNavigateToEdit={(role) => {
              setEditingRole(role);
              setCurrentView('role-edit');
            }}
            onNavigateToMenu={(role) => {
              setEditingRole(role);
              setCurrentView('role-menu');
            }}
          />
        ) : currentView === 'role-create' ? (
          <RoleCreatePage
            onNavigateBack={() => setCurrentView('roles-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'role-edit' ? (
          <RoleEditPage
            role={editingRole}
            onNavigateBack={() => setCurrentView('roles-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'role-menu' ? (
          <RoleMenuMappingPage
            initialRole={editingRole}
            onNavigateBack={() => setCurrentView('roles-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'stock-opname' ? (
          <StockOpnameListPage
            onShowToast={showToast}
            onNavigateToCreate={() => setCurrentView('stock-opname-create')}
            onNavigateToDetail={(opname) => {
              setEditingOpname(opname);
              setCurrentView('stock-opname-detail');
            }}
          />
        ) : currentView === 'stock-opname-create' ? (
          <StockOpnameCreatePage
            onNavigateBack={() => setCurrentView('stock-opname')}
            onShowToast={showToast}
          />
        ) : currentView === 'stock-opname-detail' ? (
          <StockOpnameDetailPage
            opname={editingOpname}
            onNavigateBack={() => setCurrentView('stock-opname')}
            onShowToast={showToast}
          />
        ) : currentView === 'reviews-admin' ? (
          <ReviewListPage onShowToast={showToast} />
        ) : currentView === 'review-create' ? (
          <ReviewCreatePage
            context={reviewContext}
            onNavigateBack={() => setCurrentView(reviewContext?.returnView || 'orders')}
            onShowToast={showToast}
          />
        ) : currentView === 'returns-admin' ? (
          <ReturnListPage
            onShowToast={showToast}
            onNavigateToDetail={(ret) => {
              setEditingReturn(ret);
              setCurrentView('return-detail');
            }}
          />
        ) : currentView === 'return-detail' ? (
          <ReturnDetailPage
            orderReturn={editingReturn}
            onNavigateBack={() => setCurrentView('returns-admin')}
            onShowToast={showToast}
          />
        ) : currentView === 'return-request' ? (
          <ReturnRequestPage
            context={returnContext}
            onNavigateBack={() => setCurrentView(returnContext?.returnView || 'order-detail')}
            onShowToast={showToast}
          />
        ) : (currentView === 'procurement-pos' || currentView === 'procurement') ? (
          <PurchaseOrderListPage
            onShowToast={(msg) => {
              setToastMessage(msg);
              setTimeout(() => setToastMessage(null), 3000);
            }}
            onNavigateToGRN={() => setCurrentView('procurement-grn')}
            onNavigateToBills={() => setCurrentView('procurement-bills')}
            onNavigateToCreate={() => setCurrentView('procurement-po-create')}
            onNavigateToReceive={(targetPO) => {
              setSelectedPoForDetail(targetPO);
              setPoReceiveMode(true);
              setCurrentView('procurement-po-detail');
            }}
            onViewDetail={(targetPO) => {
              setSelectedPoForDetail(targetPO);
              setPoReceiveMode(false);
              setCurrentView('procurement-po-detail');
            }}
          />
        ) : currentView === 'procurement-po-create' ? (
          <PurchaseOrderCreatePage
            onNavigateBack={() => setCurrentView('procurement-pos')}
            onShowToast={showToast}
          />
        ) : currentView === 'procurement-po-detail' ? (
          <PurchaseOrderDetailPage
            po={selectedPoForDetail}
            initialReceiveMode={poReceiveMode}
            poId={(() => {
              const rawPath = window.location.pathname.replace(/\/+$/, '');
              if (rawPath.startsWith('/admin/procurement/pos/') && rawPath !== '/admin/procurement/pos/create') {
                return decodeURIComponent(rawPath.replace('/admin/procurement/pos/', ''));
              }
              return null;
            })()}
            onNavigateBack={() => {
              setSelectedPoForDetail(null);
              setPoReceiveMode(false);
              setCurrentView('procurement-pos');
            }}
            onCancelPO={async (targetPO) => {
              try {
                await procurementService.cancelPurchaseOrder(targetPO.id);
                showToast(`Purchase Order ${targetPO.po_number} berhasil dibatalkan.`);
                setSelectedPoForDetail(await procurementService.getPurchaseOrderById(targetPO.id));
              } catch (err) {
                showToast('Gagal membatalkan Purchase Order.');
              }
            }}
            onShowToast={showToast}
          />
        ) : currentView === 'procurement-grn' ? (
          <GoodsReceiptListPage
            onShowToast={(msg) => {
              setToastMessage(msg);
              setTimeout(() => setToastMessage(null), 3000);
            }}
            onViewDetail={(grn) => {
              setSelectedGrnForDetail(grn);
              setCurrentView('procurement-grn-detail');
            }}
          />
        ) : currentView === 'procurement-grn-detail' ? (
          <GoodsReceivingDetailPage
            grn={selectedGrnForDetail}
            onNavigateBack={() => {
              setSelectedGrnForDetail(null);
              setCurrentView('procurement-grn');
            }}
            onShowToast={showToast}
          />
        ) : currentView === 'procurement-bills' ? (
          <VendorBillListPage
            onShowToast={(msg) => {
              setToastMessage(msg);
              setTimeout(() => setToastMessage(null), 3000);
            }}
            onViewDetail={(bill) => {
              setSelectedBillForDetail(bill);
              setBillPayMode(false);
              setCurrentView('procurement-bill-detail');
            }}
            onPayBill={(bill) => {
              setSelectedBillForDetail(bill);
              setBillPayMode(true);
              setCurrentView('procurement-bill-detail');
            }}
          />
        ) : currentView === 'procurement-bill-detail' ? (
          <VendorBillDetailPage
            bill={selectedBillForDetail}
            initialPayMode={billPayMode}
            onNavigateBack={() => {
              setSelectedBillForDetail(null);
              setBillPayMode(false);
              setCurrentView('procurement-bills');
            }}
            onShowToast={showToast}
          />
        ) : currentView === 'templates' ? (
          <TemplateManagementPage
            onBack={() => setCurrentView('orders')}
            onShowToast={(msg) => {
              setToastMessage(msg);
              setTimeout(() => setToastMessage(null), 3000);
            }}
          />
        ) : currentView === 'settings' ? (
          <SystemSettingsHub products={products} onShowToast={showToast} onBack={() => setCurrentView('admin-dashboard')} onOpenExpeditions={() => setCurrentView('expeditions')} />
        ) : currentView === 'expeditions' ? (
          <ExpeditionSettingsPage
            expeditions={expeditions}
            onBack={() => setCurrentView('orders')}
            onAddExpedition={(newExp) => {
              setExpeditions(prev => [newExp, ...prev]);
            }}
            onDeleteExpedition={(targetExp) => {
              setExpeditions(prev => prev.filter(e => e.id !== targetExp.id));
            }}
            onEditRate={(updatedData) => {
              setExpeditions(prev => prev.map(e => 
                e.id === updatedData.id
                  ? { ...e, rateType: updatedData.rateType, baseRate: updatedData.baseRate }
                  : e
              ));
            }}
            onSetDefault={(exp) => {
              setExpeditions(prev => prev.map(e => ({
                ...e,
                isDefault: e.id === exp.id
              })));
              setToastMessage(`${exp.name} (${exp.service}) dijadikan ekspedisi utama toko!`);
            }}
            onToggleActive={(exp) => {
              setExpeditions(prev => prev.map(e => 
                e.id === exp.id ? { ...e, isActive: !e.isActive } : e
              ));
              setToastMessage(`Status ${exp.name} (${exp.service}) diubah menjadi ${!exp.isActive ? 'Aktif' : 'Nonaktif'}.`);
            }}
            onShowToast={(msg) => {
              setToastMessage(msg);
              setTimeout(() => setToastMessage(null), 3000);
            }}
            onNavigateToCreate={() => setCurrentView('expedition-create')}
            onNavigateToEdit={(exp) => {
              setEditingExpedition(exp);
              setCurrentView('expedition-edit');
            }}
          />
        ) : currentView === 'expedition-create' ? (
          <ExpeditionCreatePage
            onAddExpedition={(newExp) => {
              setExpeditions(prev => [newExp, ...prev]);
            }}
            onNavigateBack={() => setCurrentView('expeditions')}
            onShowToast={showToast}
          />
        ) : currentView === 'expedition-edit' ? (
          <ExpeditionEditPage
            expedition={editingExpedition}
            onEditRate={(updatedData) => {
              setExpeditions(prev => prev.map(e =>
                e.id === updatedData.id
                  ? { ...e, rateType: updatedData.rateType, baseRate: updatedData.baseRate }
                  : e
              ));
            }}
            onNavigateBack={() => setCurrentView('expeditions')}
            onShowToast={showToast}
          />
        ) : currentView === 'order-success' ? (
          <OrderSuccessPage
            orderData={lastCompletedOrder}
            onContinueShopping={() => {
              setCurrentView('catalog');
              handleResetHome();
            }}
            onViewOrdersList={() => setCurrentView('orders')}
            onViewInstruction={() => {}}
            onShowToast={showToast}
          />
        ) : currentView === 'checkout' ? (
          <CheckoutPage
            checkoutItems={checkoutItems}
            availableExpeditions={expeditions}
            initialCoupon={checkoutCoupon}
            onBackToCart={() => setCurrentView('cart')}
            onShowToast={showToast}
            onNavigateLegal={(key) => setCurrentView(key)}
            onFinishOrder={async (order) => {
              // Order selesai dibuat → bersihkan persistensi checkout.
              writeStoredCheckoutItems([]);
              writeStoredCheckoutCoupon(null);
              setCheckoutCoupon(null);
              // Hapus item yang sudah di-checkout dari keranjang server (mendukung checkout sebagian).
              try {
                await Promise.all(
                  checkoutItems.map((ci) => cartService.removeItem(ci.id).catch(() => null))
                );
                await refreshCart();
              } catch {
                // abaikan; keranjang akan disinkronkan pada refresh berikutnya
              }
              setLastCompletedOrder(order);

              // Add to orders list
              const newFormattedOrder = {
                id: Date.now(),
                order_number: order.invoiceNumber,
                invoice_number: order.invoiceNumber,
                created_at: new Date().toISOString(),
                status: 'pending',
                payment_status: 'pending',
                payment_method: order.paymentMethod?.id || 'midtrans',
                payment_channel: order.paymentMethod?.name || 'Virtual Account',
                va_number: order.vaNumber,
                address: order.address,
                expedition: order.expedition,
                items: (order.items || []).map(item => ({
                  id: item.id,
                  product_id: item.id,
                  name: item.name,
                  product_name: item.name,
                  product_image: item.image_url,
                  price: item.price,
                  product_price: item.price,
                  unit_price: item.price,
                  quantity: item.quantity,
                  subtotal: item.price * item.quantity,
                  notes: item.notes
                })),
                totals: {
                  subtotal: (order.items || []).reduce((s, i) => s + (i.price * i.quantity), 0),
                  shipping_cost: order.expedition?.cost || 0,
                  insurance_cost: 1000,
                  service_fee: 1000,
                  discount_amount: order.totalSavings || 0,
                  grand_total: order.totalAmount
                }
              };
              setOrders(prev => [newFormattedOrder, ...prev]);

              // Catat transaksi keuangan baru ke buku kas (status: pending)
              const newFinancialTx = {
                id: Date.now(),
                transaction_number: `TRX/${new Date().getFullYear()}${String(new Date().getMonth() + 1).padStart(2, '0')}${String(new Date().getDate()).padStart(2, '0')}/IN-${Math.floor(1000 + Math.random() * 9000)}`,
                order_id: newFormattedOrder.id,
                order_number: newFormattedOrder.order_number,
                type: 'income',
                category: 'order_payment',
                category_label: 'Pembayaran Pesanan',
                amount: newFormattedOrder.totals.grand_total,
                description: `Pembayaran pesanan ${newFormattedOrder.order_number} (${order.paymentMethod?.name || 'Virtual Account'})`,
                payment_method: order.paymentMethod?.name || 'Midtrans Payment',
                status: 'pending',
                created_at: new Date().toISOString(),
                customer_name: order.address?.recipient_name || 'Pembeli'
              };
              setTransactions(prev => [newFinancialTx, ...prev]);

              setCurrentView('order-success');
              setToastMessage(`Pesanan ${order.invoiceNumber} berhasil dibuat!`);
            }}
          />
        ) : currentView === 'cart' ? (
          <CartPage
            cart={cart}
            isLoading={isLoadingCart}
            initialVoucher={checkoutCoupon}
            onUpdateQuantity={handleUpdateQuantity}
            onRemoveItem={handleRemoveCartItem}
            onClearCart={handleClearCart}
            onBackToShopping={() => setCurrentView('catalog')}
            onProceedToCheckout={({ selectedItems, voucher }) => {
              setCheckoutItems(selectedItems);
              writeStoredCheckoutItems(selectedItems);
              setCheckoutCoupon(voucher || null);
              writeStoredCheckoutCoupon(voucher || null);
              setCurrentView('checkout');
            }}
          />
        ) : currentView === 'detail' ? (
          isLoadingProductDetail || !selectedProduct ? (
            <div className="min-h-[60vh] flex flex-col items-center justify-center space-y-4 py-20">
              <Loader2 className="animate-spin text-amber-500" size={36} />
              <p className="font-sport font-black uppercase tracking-wider text-xs text-neutral-600">
                Memuat Detail Produk...
              </p>
            </div>
          ) : (
            <ProductDetail
              product={selectedProduct}
              onBack={() => setCurrentView('catalog')}
              onAddToCart={handleAddToCart}
              onBuyNow={handleBuyNow}
              onSelectCategory={handleSelectCategory}
              onOpenRegister={() => setCurrentView('register')}
              onOpenCart={handleOpenCart}
              onShowToast={showToast}
            />
          )
        ) : (
          <>
            {/* 3. Hero Campaign Banner Carousel */}
            <HeroCampaignBanner
              content={storefrontContent}
              products={products}
              onBuyNowClick={(targetProductOrId) => {
                if (targetProductOrId) {
                  const found = typeof targetProductOrId === 'object' && targetProductOrId.id
                    ? (products.find((p) => p.id === targetProductOrId.id) || targetProductOrId)
                    : products.find((p) => p.id === Number(targetProductOrId));
                  if (found) {
                    handleBuyNow(found, 1);
                    return;
                  }
                }
                const el = document.getElementById('product-catalog');
                if (el) el.scrollIntoView({ behavior: 'smooth' });
              }}
              onExploreClick={(targetProductOrId) => {
                if (targetProductOrId) {
                  const found = typeof targetProductOrId === 'object' && targetProductOrId.id
                    ? (products.find((p) => p.id === targetProductOrId.id) || targetProductOrId)
                    : products.find((p) => p.id === Number(targetProductOrId));
                  if (found) {
                    handleSelectProduct(found);
                    return;
                  }
                }
                const el = document.getElementById('sport-categories');
                if (el) el.scrollIntoView({ behavior: 'smooth' });
              }}
            />

            {/* 4. Populer Sekarang (Horizontal Chips Slider) */}
            <PopularChipsBar
              content={storefrontContent}
              onSelectChip={(query) => {
                setSearchQuery(query);
                setSelectedCategoryId(null);
                const el = document.getElementById('product-catalog');
                if (el) el.scrollIntoView({ behavior: 'smooth' });
              }}
            />


            <div className="px-4 sm:px-8 lg:px-12">
              <PromoBanner
                content={storefrontContent}
                onActionClick={() => {
                  const el = document.getElementById('product-catalog');
                  if (el) el.scrollIntoView({ behavior: 'smooth' });
                }}
              />
            </div>

            {/* 6. Produk Unggulan & Etalase Varian (Benchmark: adidas.co.id Grid) */}
            <ProductGrid
              products={filteredProducts}
              isLoading={isLoadingProducts}
              currentUser={currentUser}
              sortBy={sortBy}
              onSortChange={setSortBy}
              onAddToCart={handleAddToCart}
              onSelectProduct={handleSelectProduct}
              categoryTitle={activeCategory ? activeCategory.name : null}
              heading={storefrontContent.catalog_heading}
              searchQuery={searchQuery}
              onClearSearch={() => setSearchQuery('')}
              activeFilters={{
                minPrice,
                maxPrice,
                onlyOfficial,
                onlyFreeShipping,
                onlyDiscount,
                minRating,
                selectedLocation
              }}
              onClearFilter={handleClearSingleFilter}
              onResetFilters={handleResetFilters}
              onSelectMinRating={setMinRating}
            />

            {/* 7. Tusko Club Loyalty Banner */}
            <TuskoClubBanner
              content={storefrontContent}
              onJoinClick={() => setCurrentView('register')}
            />
          </>
        )}
      </main>
      </div>

      {/* 8. Footer Standar E-Commerce Adidas (Hanya di Toko Publik) */}
      {!isAdminView && (
        <Footer
          onSelectCategory={(term) => {
            setSearchQuery(term);
            setSelectedCategoryId(null);
            setCurrentView('catalog');
            const el = document.getElementById('product-catalog');
            if (el) el.scrollIntoView({ behavior: 'smooth' });
          }}
          onOpenOrders={() => setCurrentView(currentUser?.role === 'admin' ? 'orders' : 'my-orders')}
          onNavigateLegal={(key) => setCurrentView(key)}
          storeProfile={storeProfile}
          navCategories={navCategories}
          onNavigateCategory={(cat) => {
            setSearchQuery('');
            setSelectedCategoryId(cat?.id ?? null);
            setCurrentView('catalog');
            const el = document.getElementById('product-catalog');
            if (el) el.scrollIntoView({ behavior: 'smooth' });
          }}
        />
      )}
    </div>
  );
}
