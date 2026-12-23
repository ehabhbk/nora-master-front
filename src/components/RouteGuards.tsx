import { Navigate, Outlet } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

export function ProtectedRoute({ roles }: { roles?: string[] }) {
  const { user, loading, hasRole } = useAuth();
  if (loading) return <div className="min-h-screen flex items-center justify-center text-green-800 font-bold">جاري التحميل...</div>;
  if (!user) return <Navigate to="/login" replace />;
  if (roles && roles.length > 0 && !hasRole(...roles)) return <Navigate to="/dashboard" replace />;
  return <Outlet />;
}

export function GuestRoute() {
  const { user, loading } = useAuth();
  if (loading) return <div className="min-h-screen flex items-center justify-center text-green-800 font-bold">جاري التحميل...</div>;
  if (user) return <Navigate to="/dashboard" replace />;
  return <Outlet />;
}
