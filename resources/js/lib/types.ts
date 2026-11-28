export type Dict<T = any> = Record<string, T>;
export interface CreatorCard {
  id: string; name: string; username: string; photo: string | null; city: string | null;
  categories: { slug: string; name: string }[]; followers: string; rating: number; reviews: number;
  verified: boolean; featured: boolean; price: number | null; badges: string[];
}
export interface Shared {
  area: 'public' | 'brand' | 'creator' | 'admin';
  app: { name: string; tagline?: string; url: string; locale: string; locales: Dict<string>; mode: string; logo_dark: string; logo_light: string; icon: string;
    features: Dict<boolean>; turnstile?: string | null; reverb?: any; support_whatsapp?: string; admin_base?: string | null };
  t: Dict<string>;
  auth: { brand: any; creator: any; admin: any };
  flash: { success?: string; error?: string; data?: any };
  site?: { menus: Dict<{ title: string; items: MenuItem[] }>; offer: { text: string; code?: string; link?: string } | null; footer: any } | null;
  seo: any; csrf: string; errors?: Dict<string>;
}
export interface MenuItem { id: number; label: string; url: string; badge?: string; icon?: string; new_tab?: boolean; parent?: number | null }
export interface Paginated<T> { data: T[]; links?: any[]; current_page?: number; last_page?: number; next_page_url?: string | null; prev_page_url?: string | null; total?: number; from?: number; to?: number }
