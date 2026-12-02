<x-admin-layout>
    @section('page_title', 'Cadastrar Novo Produto')

    @include('admin.products._form', [
        'mode' => 'create',
        'product' => null,
        'categories' => $categories,
    ])
</x-admin-layout>
