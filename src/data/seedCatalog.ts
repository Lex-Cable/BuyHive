import { Occasion } from '../types/buyhive';
import { IMG_ARTISAN, IMG_BEAUTY, IMG_ELECTRONICS, IMG_FASHION, IMG_FITNESS, IMG_FURNITURE, IMG_HERO } from './categories';

// Static marketplace configuration and merchandising content only. Operational records must come from Laravel.
export const DEFAULT_MARKETPLACE_COMMISSION_PERCENT = 12;

export const OCCASIONS: Occasion[] = [
  { id: 'occ-1', name: 'Birthdays', slug: 'birthdays', description: 'Thoughtful inspected gifts, watches, and curated hampers.', image: IMG_FASHION },
  { id: 'occ-2', name: 'Weddings', slug: 'weddings', description: 'Fine dining ware, furniture pieces, and keepsake gifts.', image: IMG_FURNITURE },
  { id: 'occ-3', name: 'Anniversaries', slug: 'anniversaries', description: 'Leather goods, fragrances, and handcrafted jewellery.', image: IMG_BEAUTY },
  { id: 'occ-4', name: 'Graduation', slug: 'graduation', description: 'Laptops, noise-canceling headphones, and travel bags.', image: IMG_ELECTRONICS },
  { id: 'occ-5', name: "Valentine's Day", slug: 'valentines-day', description: 'Botanical skincare sets and bespoke artisan pieces.', image: IMG_BEAUTY },
  { id: 'occ-6', name: 'Christmas', slug: 'christmas', description: 'Festive home accents, electronics, and family gifts.', image: IMG_HERO },
  { id: 'occ-7', name: 'Easter', slug: 'easter', description: 'Outdoor dining sets and spring gathering essentials.', image: IMG_ARTISAN },
  { id: 'occ-8', name: "Mother's Day", slug: 'mothers-day', description: 'Handwoven kiondo totes, ceramics, and wellness kits.', image: IMG_ARTISAN },
  { id: 'occ-9', name: "Father's Day", slug: 'fathers-day', description: 'Analog watches, fitness gear, and portable power kits.', image: IMG_FITNESS },
  { id: 'occ-10', name: 'Baby Showers', slug: 'baby-showers', description: 'Safety-verified nursery furniture and organic essentials.', image: IMG_FURNITURE },
  { id: 'occ-11', name: 'Housewarming', slug: 'housewarming', description: 'Solid oak chairs, olivewood bowls, and solar backup.', image: IMG_FURNITURE },
  { id: 'occ-12', name: 'Corporate Gifting', slug: 'corporate-gifting', description: 'Executive leather satchels, desk audio, and artisan hampers.', image: IMG_FASHION },
];

export const MARKETPLACE_FAQS = [
  {
    q: 'Does BuyHive own or warehouse the products listed?',
    a: 'No. BuyHive is a multi-vendor marketplace connecting buyers with independent verified sellers across Kenya. Products stay with sellers until purchased, then BuyHive collects, conducts a Stage-2 inspection, and coordinates delivery or hub collection.',
  },
  {
    q: 'How does the Two-Stage Product Inspection system work?',
    a: 'Stage 1 happens before a listing goes live: an authorized BuyHive inspector physically verifies the product, photos, and safety/compliance checks. Stage 2 happens after you place an order: our field agent collects the item from the seller and the inspection team confirms it matches the approved listing before dispatch.',
  },
  {
    q: 'Which payment methods are supported?',
    a: 'BuyHive supports M-Pesa (prioritized for Kenya via STK Push), Visa and Mastercard debit/credit cards, PayPal, and supported bank transfers. All totals are verified server-side.',
  },
  {
    q: 'Can I contact an individual seller directly?',
    a: 'No. To protect both buyer and seller privacy and guarantee quality accountability, BuyHive manages all customer communication, logistics, returns, and support.',
  },
  {
    q: 'When can I submit order feedback and product reviews?',
    a: 'Feedback is strictly unlocked only after BuyHive confirms that your delivery has been received or your store collection has been verified with your secure collection code.',
  },
];
