<x-app-layout :title="'Add ' . $role" subtitle="A login ID and a temporary password are created. They choose their own password at first sign-in">
    <x-slot name="actions">
        <a href="{{ route('admin.users.index', ['tab' => $role === 'teacher' ? 'teachers' : 'students']) }}" class="btn btn-s"><x-icon name="back" /> Back</a>
    </x-slot>

    <form method="POST" action="{{ route('admin.users.store') }}" class="card" style="max-width:820px;display:flex;flex-direction:column;gap:24px">
        @csrf
        <input type="hidden" name="role" value="{{ $role }}">
        @include('admin.users._form')
        <div style="display:flex;justify-content:flex-end;gap:10px">
            <a href="{{ route('admin.users.index', ['tab' => $role === 'teacher' ? 'teachers' : 'students']) }}" class="btn btn-s">Cancel</a>
            <button class="btn btn-p">Add {{ $role }}</button>
        </div>
    </form>
</x-app-layout>
