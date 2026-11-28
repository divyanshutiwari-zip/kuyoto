import { HeroFacewall, HeroSplit } from './Hero';
import { CategoriesGrid, CitiesMarquee, CreatorsSpotlight, SearchBand, WorkShowcase } from './Discovery';
import { AudienceSplit, BentoFeatures, CaseStudies, ComparisonTable, Faq, HowItWorks, ImageText, LogoCloud, RichText, StatsBand, Testimonials } from './Explain';
import { AdSlot, BlogFeed, CountdownSection, CtaBanner, CustomForm, EarningCalculator, ManagementTool, Newsletter, PricingPlans, VideoEmbed, WaitlistForm } from './Convert';
import type { S } from './shared';

import { ShowcaseBrands, ShowcaseCases, ShowcaseReels, ShowcaseReviews } from './Proof';

export const SECTIONS: Record<string, (p: { s: S }) => any> = {
  showcase_reels: ShowcaseReels, showcase_cases: ShowcaseCases, showcase_reviews: ShowcaseReviews, showcase_brands: ShowcaseBrands,
  hero_facewall: HeroFacewall, hero_split: HeroSplit, categories_grid: CategoriesGrid, creators_spotlight: CreatorsSpotlight, search_band: SearchBand,
  stats_band: StatsBand, bento_features: BentoFeatures, how_it_works: HowItWorks, audience_split: AudienceSplit, work_showcase: WorkShowcase,
  cities_marquee: CitiesMarquee, testimonials: Testimonials, earning_calculator: EarningCalculator, management_tool: ManagementTool, pricing_plans: PricingPlans,
  faq: Faq, cta_banner: CtaBanner, image_text: ImageText, rich_text: RichText, logo_cloud: LogoCloud, case_studies: CaseStudies, waitlist_form: WaitlistForm,
  newsletter: Newsletter, custom_form: CustomForm, blog_feed: BlogFeed, video_embed: VideoEmbed, countdown: CountdownSection, comparison_table: ComparisonTable, ad_slot: AdSlot,
};

export function RenderSections({ sections }: { sections: S[] }) {
  return <>{sections.map((s) => { const C = SECTIONS[s.type]; return C ? <C key={s.id} s={s} /> : null; })}</>;
}
