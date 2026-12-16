<?php

namespace Tests\Unit;

use App\Rules\ValidPasswordBytes;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ValidPasswordBytesTest extends TestCase
{
    #[TestWith([72, false])]
    #[TestWith([73, true])]
    public function test_bcrypt_limit_counts_bytes(int $length, bool $fails): void
    {
        config(['hashing.driver' => 'bcrypt']);
        $password = str_repeat('á', 36).str_repeat('x', $length - 72);

        $this->assertSame($fails, Validator::make(['password' => $password], [
            'password' => [new ValidPasswordBytes],
        ])->fails());
    }

    public function test_password_with_null_byte_is_invalid(): void
    {
        $this->assertTrue(Validator::make(['password' => "contraseña\0extra"], [
            'password' => [new ValidPasswordBytes],
        ])->fails());
    }
}
