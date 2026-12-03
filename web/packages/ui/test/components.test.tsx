import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import type { Listing } from '@tolbazar/api-client';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { ProductCard, QuantityStepper, StatusBadge, discountPercent } from '../src';

afterEach(cleanup);

const fixtures = resolve(__dirname, '../../api-client/fixtures');
const page = (locale: string) =>
  JSON.parse(readFileSync(resolve(fixtures, locale, 'products.json'), 'utf8')) as { data: Listing[] };
const labels = { outOfStock: 'Out of stock', lowStock: 'Only a few left', placeholderImage: 'Image', discount: (p: number) => `-${p}%` };

describe('ProductCard', () => {
  it('renders a recorded listing with a discount and one link', () => {
    const listing = page('en').data.find((l) => l.price.compare_at)!;
    render(<ProductCard listing={listing} href="/en/p/x" labels={labels} />);
    expect(screen.getByRole('link').getAttribute('href')).toBe('/en/p/x');
    // Testing Library collapses whitespace (incl. the NBSP Intl puts after the currency).
    const text = (s: string) => s.replace(/\s+/g, ' ');
    expect(screen.getByText(text(listing.price.current.formatted))).toBeTruthy();
    expect(screen.getByText(text(listing.price.compare_at!.formatted)).tagName).toBe('S');
    expect(screen.getByText(`-${discountPercent(listing.price.current, listing.price.compare_at)}%`)).toBeTruthy();
    const img = screen.getByRole('img') as HTMLImageElement;
    expect(img.getAttribute('loading')).toBe('lazy');
    expect(img.alt).toBe(listing.product.name);
  });

  it('shows stock state and server-formatted Pashto prices', () => {
    const listing = { ...page('ps').data[0]!, in_stock: false };
    render(<ProductCard listing={listing} href="/ps/p/x" labels={labels} priority />);
    expect(screen.getByText('Out of stock')).toBeTruthy();
    expect(listing.price.current.formatted).toMatch(/[۰-۹]/);
    expect((screen.getByRole('img') as HTMLImageElement).getAttribute('loading')).toBe('eager');
  });
});

describe('discountPercent', () => {
  const m = (amount: number) => ({ amount, currency: 'AFN', formatted: '' });
  it('floors whole percents with integer maths and ignores non-discounts', () => {
    expect(discountPercent(m(130500), m(145000))).toBe(10);
    expect(discountPercent(m(7600), m(8000))).toBe(5);
    expect(discountPercent(m(100), m(300))).toBe(66);
    expect(discountPercent(m(100), m(100))).toBeNull();
    expect(discountPercent(m(100), null)).toBeNull();
  });
});

describe('QuantityStepper', () => {
  const l = { increase: 'More', decrease: 'Less', remove: 'Remove', quantity: 'Quantity' };
  it('offers remove at 1 and respects max', () => {
    const onChange = vi.fn();
    render(<QuantityStepper value={1} display="۱" max={2} onChange={onChange} labels={l} />);
    fireEvent.click(screen.getByLabelText('Remove'));
    expect(onChange).toHaveBeenLastCalledWith(0);
    fireEvent.click(screen.getByLabelText('More'));
    expect(onChange).toHaveBeenLastCalledWith(2);
    cleanup();
    render(<QuantityStepper value={2} display="2" max={2} onChange={onChange} labels={l} />);
    expect((screen.getByLabelText('More') as HTMLButtonElement).disabled).toBe(true);
    expect(screen.getByLabelText('Less')).toBeTruthy();
  });
});

it('StatusBadge uses a coloured dot with a text-coloured label', () => {
  render(<StatusBadge tone="success">Delivered</StatusBadge>);
  expect(screen.getByText('Delivered').className).toContain('text-text');
});
