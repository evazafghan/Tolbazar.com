<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Structured details for real estate, vehicles and handicrafts (RATING_SYSTEM.md Part B).
 * Each row extends exactly one listing, a product or an auction (1:1), and is deleted with it.
 * Images stay on the listing (product_images / auction_images).
 */
return new class extends Migration
{
    public function up(): void
    {
        $parent = <<<'SQL'
          id           bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          product_id   bigint UNIQUE REFERENCES products(id) ON DELETE CASCADE,
          auction_id   bigint UNIQUE REFERENCES auctions(id) ON DELETE CASCADE,
          CHECK (num_nonnulls(product_id, auction_id) = 1),
        SQL;
        DB::unprepared(<<<SQL
        CREATE TABLE property_details (
          $parent
          purpose        varchar(8)  NOT NULL CHECK (purpose IN ('sale', 'rent')),
          property_type  varchar(16) NOT NULL CHECK (property_type IN ('house', 'apartment', 'land', 'shop', 'office', 'other')),
          area_m2        integer     NOT NULL CHECK (area_m2 BETWEEN 1 AND 10000000),
          rooms          smallint    CHECK (rooms BETWEEN 0 AND 100),
          floor          smallint    CHECK (floor BETWEEN -5 AND 200),
          has_deed       boolean     NOT NULL,
          deed_type      varchar(16) CHECK (deed_type IN ('sharia', 'customary', 'other')),
          features       text[]      NOT NULL DEFAULT '{}' CHECK (cardinality(features) <= 12),
          created_at     timestamptz NOT NULL DEFAULT now(),
          updated_at     timestamptz NOT NULL DEFAULT now(),
          -- Auctions of property are sales only (no auctioned tenancies).
          CHECK (auction_id IS NULL OR purpose = 'sale'),
          CHECK (has_deed OR deed_type IS NULL)
        );
        CREATE INDEX property_details_search ON property_details (purpose, property_type, rooms, area_m2);

        CREATE TABLE vehicle_details (
          $parent
          make            varchar(40) NOT NULL CHECK (length(make) BETWEEN 2 AND 40),
          model           varchar(60) NOT NULL CHECK (length(model) BETWEEN 1 AND 60),
          year            smallint    NOT NULL CHECK (year BETWEEN 1950 AND 2100),
          mileage_km      integer     CHECK (mileage_km BETWEEN 0 AND 5000000),
          fuel            varchar(10) NOT NULL CHECK (fuel IN ('petrol', 'diesel', 'hybrid', 'electric', 'lpg', 'cng')),
          transmission    varchar(10) NOT NULL CHECK (transmission IN ('manual', 'automatic')),
          plate_province  varchar(8)  REFERENCES provinces(code),
          customs_cleared boolean     NOT NULL,
          -- Private: the seller and moderators only, never in public responses or the search index.
          vin             varchar(17) CHECK (vin ~ '^[A-HJ-NPR-Z0-9]{11,17}$'),
          created_at      timestamptz NOT NULL DEFAULT now(),
          updated_at      timestamptz NOT NULL DEFAULT now()
        );
        CREATE INDEX vehicle_details_search ON vehicle_details (lower(make), year);

        CREATE TABLE handicraft_details (
          $parent
          origin_province varchar(8)  REFERENCES provinces(code),
          artisan_name    varchar(80) CHECK (length(artisan_name) BETWEEN 2 AND 80),
          materials       text[]      NOT NULL CHECK (cardinality(materials) BETWEEN 1 AND 8),
          technique       varchar(80) CHECK (length(technique) BETWEEN 2 AND 80),
          -- The seller declares the item is made by hand; required to list in this vertical.
          handmade        boolean     NOT NULL CHECK (handmade),
          created_at      timestamptz NOT NULL DEFAULT now(),
          updated_at      timestamptz NOT NULL DEFAULT now()
        );
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS handicraft_details, vehicle_details, property_details');
    }
};
