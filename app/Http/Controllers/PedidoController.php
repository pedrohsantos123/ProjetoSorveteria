<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Produto;
use Illuminate\Http\Request;

class PedidoController extends Controller
{
    // Listar pedidos
    public function index()
    {
        return Pedido::with('cliente', 'produtos')->get();
    }

    // Ver pedido específico
    public function show($id)
    {
        return Pedido::with('cliente', 'produtos')->findOrFail($id);
    }

    // Criar pedido
    public function store(Request $request)
    {
        $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'produtos' => 'required|array',
            'produtos.*.produto_id' => 'required|exists:produtos,id',
            'produtos.*.quantidade' => 'required|integer|min:1',
        ]);

        $pedido = Pedido::create([
            'cliente_id' => $request->cliente_id,
            'total' => 0, // será calculado abaixo
        ]);

        $total = 0;
        foreach ($request->produtos as $item) {
            $produto = Produto::findOrFail($item['produto_id']);
            $preco = $produto->preco;
            $quantidade = $item['quantidade'];

            $pedido->produtos()->attach($produto->id, [
                'quantidade' => $quantidade,
                'preco_unitario' => $preco,
            ]);

            $total += $preco * $quantidade;
        }

        $pedido->update(['total' => $total]);

        return response()->json($pedido->load('cliente', 'produtos'), 201);
    }

    // Atualizar status do pedido
    public function update(Request $request, $id)
    {
        $pedido = Pedido::findOrFail($id);

        $request->validate([
            'status' => 'required|in:pendente,entregue,cancelado',
        ]);

        $pedido->update([
            'status' => $request->status
        ]);

        return response()->json($pedido->load('cliente', 'produtos'));
    }

    // Deletar pedido
    public function destroy($id)
    {
        $pedido = Pedido::findOrFail($id);
        $pedido->delete();

        return response()->json(['message' => 'Pedido removido com sucesso']);
    }
}
