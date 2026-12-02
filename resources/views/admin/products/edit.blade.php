<x-admin-layout>
    @section('page_title', 'Editar Produto: ' . $product->name)

    @include('admin.products._form', [
        'mode' => 'edit',
        'product' => $product,
        'categories' => $categories,
    ])
</x-admin-layout>
