/**
 * Vendor API client and contracts (VENDOR_WEB.md §3). Server-side only: the vendor website calls it with the token
 * from its HttpOnly session cookie. Every business-scoped call answers 404 for a business the caller is not a member
 * of (CLAUDE.md rule 8) and 403 VENDOR_ROLE_FORBIDDEN for an action the caller's role may not take.
 */
import { z } from 'zod';
import { createCaller, path, type ApiOptions } from './index';
import { isoDate, province, user, uuid, type Province, type User } from './schemas';

export const businessRole = z.enum(['owner', 'manager', 'staff']);
export const businessStatus = z.enum(['draft', 'pending_review', 'approved', 'rejected', 'suspended']);
export const businessType = z.enum(['sole_trader', 'company', 'cooperative', 'ngo']);

export const business = z.strictObject({
  uuid,
  legal_name: z.string(),
  /** In the request's language (falls back through ps → fa → en). */
  display_name: z.string().nullable(),
  type: businessType,
  licence_number: z.string().nullable(),
  /** Only ever the last 4 characters. */
  tax_number_last4: z.string().nullable(),
  phone: z.string().nullable(),
  email: z.string().nullable(),
  province: province.nullable(),
  address_text: z.string().nullable(),
  status: businessStatus,
  /** The reviewer's reason when rejected or suspended. */
  status_reason: z.string().nullable(),
  submitted_at: isoDate.nullable(),
  approved_at: isoDate.nullable(),
  my_role: businessRole.optional(),
  created_at: isoDate.nullable(),
});

export const documentType = z.enum(['business_licence', 'tax_certificate', 'national_id', 'other']);
export const businessDocument = z.strictObject({
  uuid,
  type: documentType,
  original_name: z.string().nullable(),
  mime_type: z.string(),
  size_bytes: z.number().int(),
  status: z.enum(['pending', 'approved', 'rejected']),
  /** The reviewer's note (e.g. why it was rejected). */
  notes: z.string().nullable(),
  reviewed_at: isoDate.nullable(),
  created_at: isoDate.nullable(),
});

export const invitation = z.strictObject({
  uuid,
  role: businessRole,
  business: z.strictObject({ uuid, display_name: z.string().nullable() }),
  created_at: isoDate.nullable(),
});

export const twoFactorChallenge = z.strictObject({
  challenge_id: z.string(),
  method: z.enum(['totp', 'sms']),
  expires_in: z.number().int(),
});

/** The signed-in person (GET /me), with whether a password is set. */
export const vendorMe = user.and(z.object({ has_password: z.boolean() }));

export type BusinessRole = z.infer<typeof businessRole>;
export type BusinessStatus = z.infer<typeof businessStatus>;
export type BusinessType = z.infer<typeof businessType>;
export type Business = z.infer<typeof business>;
export type DocumentType = z.infer<typeof documentType>;
export type BusinessDocument = z.infer<typeof businessDocument>;
export type Invitation = z.infer<typeof invitation>;
export type TwoFactorChallenge = z.infer<typeof twoFactorChallenge>;
export type VendorMe = User & { has_password: boolean };

/** Fields of POST /vendor/businesses and PATCH /vendor/businesses/{business}. */
export interface BusinessInput {
  legal_name?: string;
  display_name?: Partial<Record<'ps' | 'fa' | 'en', string>>;
  type?: BusinessType;
  licence_number?: string | null;
  tax_number?: string | null;
  phone?: string;
  email?: string | null;
  province_code?: string;
  address_text?: string | null;
}

export function createVendorApi(opts: ApiOptions) {
  const { call, file } = createCaller(opts);
  const data = <T>(p: Promise<{ data: T }>) => p.then((r) => r.data);

  return {
    // Account
    me: () => data(call<{ data: VendorMe }>('GET', path('/me'))),
    updateMe: (body: { name?: string | null; locale?: string }) => data(call<{ data: VendorMe }>('PATCH', path('/me'), body)),
    setPassword: (body: { current_password?: string; password: string; password_confirmation: string }) =>
      call<void>('PUT', path('/me/password'), body),
    logout: () => call<void>('POST', path('/auth/logout')),
    logoutAll: () => call<void>('POST', path('/auth/logout-all')),
    provinces: () => data(call<{ data: Province[] }>('GET', path('/geo/provinces'))),

    // Invitations addressed to me
    invitations: () => data(call<{ data: Invitation[] }>('GET', path('/vendor/invitations'))),
    acceptInvitation: (id: string) =>
      data(call<{ data: { business_uuid: string; role: BusinessRole; status: 'active' } }>('POST', path('/vendor/invitations/{invitation}/accept', id))),
    declineInvitation: (id: string) => call<void>('POST', path('/vendor/invitations/{invitation}/decline', id)),

    // Businesses I belong to; applying
    businesses: () => data(call<{ data: Business[] }>('GET', path('/vendor/businesses'))),
    business: (b: string) => data(call<{ data: Business }>('GET', path('/vendor/businesses/{business}', b))),
    createBusiness: (body: BusinessInput) => data(call<{ data: Business }>('POST', path('/vendor/businesses'), body)),
    updateBusiness: (b: string, body: BusinessInput) => data(call<{ data: Business }>('PATCH', path('/vendor/businesses/{business}', b), body)),
    submitBusiness: (b: string) => data(call<{ data: Business }>('POST', path('/vendor/businesses/{business}/submit', b))),
    documents: (b: string) => data(call<{ data: BusinessDocument[] }>('GET', path('/vendor/businesses/{business}/documents', b))),
    /** Multipart: `type` and `file` (PDF, JPEG, PNG or WebP; the API checks the content, max 10 MB). */
    uploadDocument: (b: string, form: FormData) =>
      data(call<{ data: BusinessDocument }>('POST', path('/vendor/businesses/{business}/documents', b), form)),
    documentFile: (b: string, doc: string) => file(path('/vendor/businesses/{business}/documents/{document}/file', b, doc)),

    /** Other vendor areas through one typed door: the path must exist in the OpenAPI spec (see `path`). */
    get: <T = unknown>(url: string) => call<T>('GET', url),
    post: <T = unknown>(url: string, body: unknown = {}, headers: Record<string, string> = {}) => call<T>('POST', url, body, headers),
    put: <T = unknown>(url: string, body: unknown = {}) => call<T>('PUT', url, body),
    patch: <T = unknown>(url: string, body: unknown = {}) => call<T>('PATCH', url, body),
    delete: <T = unknown>(url: string) => call<T>('DELETE', url),
  };
}

export type VendorApi = ReturnType<typeof createVendorApi>;
