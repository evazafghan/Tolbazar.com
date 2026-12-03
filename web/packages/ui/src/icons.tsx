import {
  BookOpen,
  Building2,
  Car,
  ChevronLeft,
  ChevronRight,
  Dumbbell,
  HeartPulse,
  LayoutGrid,
  Palette,
  ShoppingBasket,
  Shirt,
  Smartphone,
  Sofa,
  Tv,
  UtensilsCrossed,
  type LucideIcon,
} from 'lucide-react';
import { cn } from './cn';

/** Backend category `icon` names (Catalog seeds) mapped to icons; unknown names fall back to a grid. */
const categoryIcons: Record<string, LucideIcon> = {
  'shopping-basket': ShoppingBasket,
  tv: Tv,
  shirt: Shirt,
  sofa: Sofa,
  'heart-pulse': HeartPulse,
  utensils: UtensilsCrossed,
  smartphone: Smartphone,
  car: Car,
  building: Building2,
  palette: Palette,
  dumbbell: Dumbbell,
  'book-open': BookOpen,
  grid: LayoutGrid,
};

export function CategoryIcon({ name, className }: { name: string | null; className?: string }) {
  const Icon = (name && categoryIcons[name]) || LayoutGrid;
  return <Icon aria-hidden="true" className={cn('size-6', className)} strokeWidth={1.75} />;
}

/** "Forward" chevron: points right in LTR and left in RTL (directional icons flip, §4). */
export function ChevronForward({ className }: { className?: string }) {
  return <ChevronRight aria-hidden="true" className={cn('size-5 rtl:hidden', className)} />;
}
export function ChevronForwardRtl({ className }: { className?: string }) {
  return <ChevronLeft aria-hidden="true" className={cn('hidden size-5 rtl:inline', className)} />;
}
