export type UserRole = 'user' | 'maker' | 'super_admin';

export interface User {
  id: number;
  name: string;
  username: string;
  email: string;
  role: UserRole;
  avatar_url?: string | null;
  bio?: string | null;
  created_at?: string;
}

export interface Category {
  id: number;
  name: string;
  slug: string;
  description: string;
  icon: string;
  product_count: number;
}

export interface Tag {
  id: number;
  name: string;
  slug: string;
  usage_count?: number;
}

export interface ProductFeature {
  id?: number;
  title: string;
  description?: string | null;
  sort_order?: number;
}

export interface ProductMedia {
  id?: number;
  media_type: 'logo' | 'screenshot' | 'gallery' | 'video';
  url: string;
  alt_text?: string | null;
  sort_order?: number;
}

export interface LaunchBadge {
  code: string;
  label: string;
  period_type: 'daily' | 'weekly' | 'monthly' | 'yearly' | 'special';
  color_token: string;
  period_key?: string;
}

export interface Review {
  id: number;
  product_id: number;
  rating: number;
  title: string;
  body: string;
  pros?: string | null;
  cons?: string | null;
  author_name: string;
  author_username: string;
  created_at: string;
}

export type PricingModel = 'free' | 'freemium' | 'paid' | 'open_source';
export type RankingPeriod = 'daily' | 'weekly' | 'monthly' | 'yearly';
export type LaunchOption = 'free_waitlist' | 'fast_track' | 'skip_the_line' | 'relaunch';

export interface Product {
  id: number;
  name: string;
  slug: string;
  tagline: string;
  description?: string;
  website_url: string;
  logo_url?: string | null;
  pricing_model: PricingModel;
  category_id?: number;
  category_name: string;
  category_slug: string;
  maker_name: string;
  maker_username: string;
  upvotes_count: number;
  comments_count: number;
  reviews_count?: number;
  average_rating?: number;
  launched_at: string;
  launch_option?: LaunchOption;
  has_upvoted?: boolean;
  is_bookmarked?: boolean;
  tags?: Tag[];
  features?: ProductFeature[];
  media?: ProductMedia[];
  badges?: LaunchBadge[];
}

export interface AlternativeGroup {
  id: number;
  name: string;
  slug: string;
  tagline: string;
  category_name: string;
  alternatives_count: number;
}

export interface CreateProductInput {
  name: string;
  tagline: string;
  description: string;
  category_id: number;
  website_url: string;
  logo_url?: string;
  pricing_model: PricingModel;
  tag_ids: number[];
  features: { title: string; description?: string }[];
  screenshots: string[];
  launch_option: LaunchOption;
  launch_date: string;
}

export interface AuthResponse {
  user: User;
  token: string;
}

export interface ProductQuery {
  category?: string;
  q?: string;
  pricing?: string;
  page?: number;
}
