{{-- Dialog konfirmasi Sign out. Ganti action ke route logout Laravel milikmu. --}}
<dialog id="signout-dialog" class="dialog">
    <div class="dialog-header">
        <h2 class="dialog-title">Sign out</h2>
        <p class="dialog-desc">Are you sure you want to sign out? You will need to sign in again to access your account.</p>
    </div>
    <form method="POST" action="{{ Route::has('logout') ? route('logout') : url('/logout') }}" class="dialog-footer">
        @csrf
        <button type="button" class="btn btn-outline" data-dialog-close>Cancel</button>
        <button type="submit" class="btn btn-destructive">Sign out</button>
    </form>
</dialog>
