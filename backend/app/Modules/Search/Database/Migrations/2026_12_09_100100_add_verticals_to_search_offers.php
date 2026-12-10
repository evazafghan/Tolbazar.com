<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/* Adds the category vertical and vehicle / property details to `search_offers` for filters. */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE VIEW search_offers AS
        SELECT
          sp.id                AS offer_id,
          sp.uuid              AS offer_uuid,
          sp.business_id,
          sp.store_id,
          sp.product_id,
          sp.variant_id,
          sp.price_amount,
          sp.compare_at_amount,
          sp.currency,
          sp.max_per_order,
          i.track_stock,
          i.on_hand,
          i.reserved,
          (NOT i.track_stock OR i.on_hand - i.reserved > 0) AS in_stock,
          p.uuid               AS product_uuid,
          p.slug               AS product_slug,
          p.name               AS product_name,
          p.brand,
          p.condition,
          p.category_id,
          p.search_tsv,
          p.approved_at,
          v.uuid               AS variant_uuid,
          v.attributes         AS variant_attributes,
          v.is_default         AS variant_is_default,
          s.uuid               AS store_uuid,
          s.slug               AS store_slug,
          s.name               AS store_name,
          pr.code              AS province_code,
          img.disk             AS image_disk,
          img.variants         AS image_variants,
          (sp.is_active AND v.is_active AND p.status = 'approved' AND p.deleted_at IS NULL
            AND s.status = 'active' AND b.status = 'approved') AS is_visible,
          -- Phase 12 verticals (RATING_SYSTEM.md Part B): appended so the view can be replaced in place.
          c.vertical           AS category_vertical,
          lower(vd.make)       AS vehicle_make,
          vd.year              AS vehicle_year,
          vd.fuel              AS vehicle_fuel,
          vd.transmission      AS vehicle_transmission,
          pd.purpose           AS property_purpose,
          pd.property_type     AS property_type,
          pd.rooms             AS property_rooms,
          pd.area_m2           AS property_area_m2
        FROM store_products sp
        JOIN inventories i       ON i.store_product_id = sp.id
        JOIN products p          ON p.id = sp.product_id
        JOIN product_variants v  ON v.id = sp.variant_id
        JOIN stores s            ON s.id = sp.store_id
        JOIN businesses b        ON b.id = sp.business_id
        JOIN provinces pr        ON pr.id = s.province_id
        JOIN categories c        ON c.id = p.category_id
        LEFT JOIN vehicle_details vd  ON vd.product_id = p.id
        LEFT JOIN property_details pd ON pd.product_id = p.id
        LEFT JOIN LATERAL (
          SELECT pi.disk, pi.variants FROM product_images pi
           WHERE pi.product_id = p.id AND (pi.variant_id IS NULL OR pi.variant_id = v.id)
           ORDER BY (pi.variant_id = v.id) DESC NULLS LAST, pi.sort, pi.id LIMIT 1
        ) img ON true;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW search_offers');
        DB::unprepared(<<<'SQL'
        CREATE VIEW search_offers AS
        SELECT
          sp.id                AS offer_id,
          sp.uuid              AS offer_uuid,
          sp.business_id,
          sp.store_id,
          sp.product_id,
          sp.variant_id,
          sp.price_amount,
          sp.compare_at_amount,
          sp.currency,
          sp.max_per_order,
          i.track_stock,
          i.on_hand,
          i.reserved,
          (NOT i.track_stock OR i.on_hand - i.reserved > 0) AS in_stock,
          p.uuid               AS product_uuid,
          p.slug               AS product_slug,
          p.name               AS product_name,
          p.brand,
          p.condition,
          p.category_id,
          p.search_tsv,
          p.approved_at,
          v.uuid               AS variant_uuid,
          v.attributes         AS variant_attributes,
          v.is_default         AS variant_is_default,
          s.uuid               AS store_uuid,
          s.slug               AS store_slug,
          s.name               AS store_name,
          pr.code              AS province_code,
          img.disk             AS image_disk,
          img.variants         AS image_variants,
          (sp.is_active AND v.is_active AND p.status = 'approved' AND p.deleted_at IS NULL
            AND s.status = 'active' AND b.status = 'approved') AS is_visible
        FROM store_products sp
        JOIN inventories i       ON i.store_product_id = sp.id
        JOIN products p          ON p.id = sp.product_id
        JOIN product_variants v  ON v.id = sp.variant_id
        JOIN stores s            ON s.id = sp.store_id
        JOIN businesses b        ON b.id = sp.business_id
        JOIN provinces pr        ON pr.id = s.province_id
        LEFT JOIN LATERAL (
          SELECT pi.disk, pi.variants FROM product_images pi
           WHERE pi.product_id = p.id AND (pi.variant_id IS NULL OR pi.variant_id = v.id)
           ORDER BY (pi.variant_id = v.id) DESC NULLS LAST, pi.sort, pi.id LIMIT 1
        ) img ON true;
        SQL);
    }
};
