export interface Role { id: number; name: string; slug: string; }
export interface Region { id: number; name: string; code?: string; type: string; parent_id?: number; }
export interface User {
  id: number; name: string; email: string; phone?: string; status: string;
  organization?: string; region_id?: number; region?: Region;
  roles: Role[]; role_slugs: string[]; last_login_at?: string;
}
export interface Paginated<T> { data: T[]; current_page: number; last_page: number; per_page: number; total: number; }
export interface CropCategory { id: number; name: string; slug: string; description?: string; }
export interface Crop { id: number; crop_category_id: number; name: string; name_en?: string; variety?: string; unit: string; shelf_life_days?: number; description?: string; is_active: boolean; category?: CropCategory; }
export interface Market { id: number; name: string; code?: string; region_id: number; location?: string; type: string; manager_name?: string; contact_phone?: string; is_active: boolean; region?: Region; }
export interface Farmer { id: number; user_id?: number; region_id?: number; national_id?: string; full_name: string; phone?: string; gender?: string; birth_date?: string; address?: string; experience_years?: number; status: string; region?: Region; farms?: Farm[]; }
export interface Farm { id: number; farmer_id: number; region_id?: number; name: string; location?: string; total_area?: number; cultivated_area?: number; soil_type?: string; irrigation_type?: string; status: string; farmer?: Farmer; region?: Region; }
export interface Season { id: number; name: string; year_label?: string; start_date: string; end_date: string; notes?: string; is_active: boolean; }
export interface ProductionRecord { id: number; farm_id: number; crop_id: number; season_id?: number; planting_date?: string; harvest_date?: string; planted_area?: number; expected_quantity?: number; actual_quantity?: number; unit: string; estimated_cost?: number; quality_grade?: string; status: string; notes?: string; farm?: Farm; crop?: Crop; season?: Season; }
export interface InventoryRecord { id: number; farm_id?: number; market_id?: number; crop_id: number; quantity: number; reserved_quantity?: number; unit: string; storage_location?: string; last_updated_date?: string; status: string; notes?: string; farm?: Farm; market?: Market; crop?: Crop; }
export interface MarketPrice { id: number; market_id: number; crop_id: number; price_date: string; wholesale_price?: number; retail_price?: number; min_price?: number; max_price?: number; currency: string; unit: string; price_trend?: string; change_percent?: number; notes?: string; market?: Market; crop?: Crop; }
export interface SalesRecord { id: number; crop_id: number; market_id?: number; farm_id?: number; seller_id?: number; sale_type: string; sale_date: string; quantity: number; unit: string; unit_price: number; total_price: number; currency: string; status: string; notes?: string; crop?: Crop; market?: Market; farm?: Farm; }
export interface DemandRecord { id: number; crop_id: number; market_id?: number; region_id?: number; period_start: string; period_end: string; demand_quantity: number; supplied_quantity?: number; unit: string; demand_level: string; source_type?: string; notes?: string; crop?: Crop; market?: Market; region?: Region; }
export interface NotificationItem { id: number; title: string; message: string; type: string; link?: string; is_read: boolean; created_at: string; }
