import { BrowserRouter, Route, Routes } from 'react-router-dom';
import { AuthProvider } from '@/context/AuthContext';
import { PublicLayout } from '@/components/layout/PublicLayout';
import { AppLayout } from '@/components/layout/AppLayout';
import { ProtectedRoute } from '@/components/common/ProtectedRoute';
import { HomePage } from '@/pages/HomePage';
import { DiscoveryPage } from '@/pages/DiscoveryPage';
import { CategoriesPage } from '@/pages/CategoriesPage';
import { RankingsPage } from '@/pages/RankingsPage';
import { ProductDetailPage } from '@/pages/ProductDetailPage';
import { LaunchpadPage } from '@/pages/LaunchpadPage';
import { ComparePage } from '@/pages/ComparePage';
import { AlternativesPage } from '@/pages/AlternativesPage';
import { DealsPage } from '@/pages/DealsPage';
import { CommunityPage } from '@/pages/CommunityPage';
import { MakerProfilePage } from '@/pages/MakerProfilePage';
import { DashboardPage } from '@/pages/dashboard/DashboardPage';
import { WorkspacePage } from '@/pages/org/WorkspacePage';
import { BillingPage } from '@/pages/billing/BillingPage';
import { AdminPage } from '@/pages/admin/AdminPage';
import { LoginPage } from '@/pages/auth/LoginPage';
import { RegisterPage } from '@/pages/auth/RegisterPage';
import { NotFoundPage } from '@/pages/NotFoundPage';

export function App() {
  return (
    <AuthProvider>
      <BrowserRouter>
        <Routes>
          {/* Public routes */}
          <Route element={<PublicLayout />}>
            <Route path="/" element={<HomePage />} />
            <Route path="/discover" element={<DiscoveryPage />} />
            <Route path="/categories" element={<CategoriesPage />} />
            <Route path="/rankings" element={<RankingsPage />} />
            <Route path="/products/:slug" element={<ProductDetailPage />} />

            <Route path="/launchpad" element={<LaunchpadPage />} />
            <Route path="/compare" element={<ComparePage />} />
            <Route path="/alternatives" element={<AlternativesPage />} />
            <Route path="/deals" element={<DealsPage />} />
            <Route path="/community" element={<CommunityPage />} />
            <Route path="/makers/:username" element={<MakerProfilePage />} />

            <Route path="/login" element={<LoginPage />} />
            <Route path="/register" element={<RegisterPage />} />
            <Route path="*" element={<NotFoundPage />} />
          </Route>

          {/* Protected workspace routes */}
          <Route
            element={
              <ProtectedRoute>
                <AppLayout />
              </ProtectedRoute>
            }
          >
            <Route path="/dashboard" element={<DashboardPage />} />
            <Route path="/org" element={<WorkspacePage />} />
            <Route path="/billing" element={<BillingPage />} />
            <Route
              path="/admin"
              element={
                <ProtectedRoute allowedRoles={['super_admin']}>
                  <AdminPage />
                </ProtectedRoute>
              }
            />
          </Route>
        </Routes>
      </BrowserRouter>
    </AuthProvider>
  );
}

export default App;
