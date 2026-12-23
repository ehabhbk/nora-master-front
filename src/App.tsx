import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { AuthProvider } from './context/AuthContext';
import { ProtectedRoute, GuestRoute } from './components/RouteGuards';
import AppLayout from './layouts/AppLayout';
import LoginPage from './pages/LoginPage';
import RegisterPage from './pages/RegisterPage';
import DashboardPage from './pages/DashboardPage';
import CropsPage from './pages/CropsPage';
import ProductionPage from './pages/ProductionPage';
import InventoryPage from './pages/InventoryPage';
import MarketsPage from './pages/MarketsPage';
import PricesPage from './pages/PricesPage';
import SalesPage from './pages/SalesPage';
import DemandPage from './pages/DemandPage';
import ForecastingPage from './pages/ForecastingPage';
import SurveysPage from './pages/SurveysPage';
import RecommendationsPage from './pages/RecommendationsPage';
import ReportsPage from './pages/ReportsPage';
import DataQualityPage from './pages/DataQualityPage';
import NotificationsPage from './pages/NotificationsPage';
import SettingsPage from './pages/SettingsPage';
import UsersPage from './pages/UsersPage';
import FarmersPage from './pages/FarmersPage';
import FarmsPage from './pages/FarmsPage';

export default function App() {
  return (
    <AuthProvider>
      <BrowserRouter>
        <Routes>
          <Route element={<GuestRoute />}>
            <Route path="/login" element={<LoginPage />} />
            <Route path="/register" element={<RegisterPage />} />
          </Route>

          <Route element={<ProtectedRoute />}>
            <Route element={<AppLayout />}>
              <Route path="/" element={<Navigate to="/dashboard" replace />} />
              <Route path="/dashboard" element={<DashboardPage />} />
              <Route path="/crops" element={<CropsPage />} />
              <Route path="/production" element={<ProductionPage />} />
              <Route path="/inventory" element={<InventoryPage />} />
              <Route path="/markets" element={<MarketsPage />} />
              <Route path="/prices" element={<PricesPage />} />
              <Route path="/sales" element={<SalesPage />} />
              <Route path="/demand" element={<DemandPage />} />
              <Route path="/forecasting" element={<ForecastingPage />} />
              <Route path="/surveys" element={<SurveysPage />} />
              <Route path="/recommendations" element={<RecommendationsPage />} />
              <Route path="/reports" element={<ReportsPage />} />
              <Route path="/data-quality" element={<DataQualityPage />} />
              <Route path="/notifications" element={<NotificationsPage />} />
              <Route path="/settings" element={<SettingsPage />} />
              <Route path="/users" element={<UsersPage />} />
              <Route path="/farmers" element={<FarmersPage />} />
              <Route path="/farms" element={<FarmsPage />} />
            </Route>
          </Route>

          <Route path="*" element={<Navigate to="/dashboard" replace />} />
        </Routes>
      </BrowserRouter>
    </AuthProvider>
  );
}
