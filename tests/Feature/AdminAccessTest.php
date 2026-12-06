<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    public function test_admin_user_passes_middleware(): void
    {
        $user = new User();
        $user->role = 'admin';

        $request = Request::create('/admin/products');
        $request->setUserResolver(fn () => $user);

        $result = (new EnsureUserIsAdmin())->handle($request, fn () => response('passed'));

        $this->assertSame('passed', $result->getContent());
    }

    public function test_non_admin_user_is_forbidden(): void
    {
        $user = new User();
        $user->role = 'customer';

        $request = Request::create('/admin/products');
        $request->setUserResolver(fn () => $user);

        $this->expectException(HttpException::class);

        (new EnsureUserIsAdmin())->handle($request, fn () => 'passed');
    }

    public function test_guest_user_is_forbidden(): void
    {
        $request = Request::create('/admin/products');
        $request->setUserResolver(fn () => null);

        $this->expectException(HttpException::class);

        (new EnsureUserIsAdmin())->handle($request, fn () => 'passed');
    }
}
