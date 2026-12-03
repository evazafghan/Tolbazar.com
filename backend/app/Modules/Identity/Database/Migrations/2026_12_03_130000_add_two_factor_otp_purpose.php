<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        ALTER TABLE otp_codes DROP CONSTRAINT otp_codes_purpose_check;
        ALTER TABLE otp_codes ADD CONSTRAINT otp_codes_purpose_check
          CHECK (purpose IN ('login','change_phone','two_factor','delivery_confirm'));
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DELETE FROM otp_codes WHERE purpose = 'two_factor';
        ALTER TABLE otp_codes DROP CONSTRAINT otp_codes_purpose_check;
        ALTER TABLE otp_codes ADD CONSTRAINT otp_codes_purpose_check
          CHECK (purpose IN ('login','change_phone','delivery_confirm'));
        SQL);
    }
};
