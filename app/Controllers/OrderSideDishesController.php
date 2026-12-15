<?php

namespace App\Controllers;

use App\Models\Order;
use App\Models\OrderSideDish;
use App\Models\SideDish;
use Core\Http\Controllers\Controller;
use Core\Http\Request;

class OrderSideDishesController extends Controller
{
    public function create(Request $request): void
    {
        $order = Order::findById($request->getParam('order_id'));

        if ($order === null) {
            $this->renderError('Pedido não encontrado');
            return;
        }

        if (!$order->isOrdered()) {
            $this->renderError('Só é possível alterar os acompanhamentos de pedidos encomendados');
            return;
        }

        $orderSideDish = new OrderSideDish([
            'order_id' => $order->id,
            'side_dish_id' => $request->getParam('side_dish_id'),
            'quantity' => $request->getParam('quantity'),
        ]);

        if (!$orderSideDish->save()) {
            $this->renderError(
                'Não foi possível adicionar: use uma quantidade inteira maior que zero'
                . ' e um acompanhamento que ainda não está no pedido'
            );            
            return;
        }

        $sideDish = SideDish::findById($orderSideDish->side_dish_id);
        $this->renderJson('order_side_dishes/create', compact('sideDish', 'orderSideDish'));
    }

    public function update(Request $request): void
    {
        $order = Order::findById($request->getParam('order_id'));

        if ($order === null) {
            $this->renderError('Pedido não encontrado');
            return;
        }

        if (!$order->isOrdered()) {
            $this->renderError('Só é possível alterar os acompanhamentos de pedidos encomendados');
            return;
        }

        $orderSideDish = OrderSideDish::findBy([
            'order_id' => $order->id,
            'side_dish_id' => $request->getParam('side_dish_id'),
        ]);

        if ($orderSideDish === null) {
            $this->renderError('Esse acompanhamento não está no pedido');
            return;
        }

        $orderSideDish->quantity = $request->getParam('quantity');

        if (!$orderSideDish->save()) {
            $this->renderError('A quantidade deve ser um número inteiro maior que zero!');
            return;
        }

        $this->renderJson('order_side_dishes/update', compact('orderSideDish'));
    }

    public function destroy(Request $request): void
    {
        $order = Order::findById($request->getParam('order_id'));

        if ($order === null) {
            $this->renderError('Pedido não encontrado');
            return;
        }

        if (!$order->isOrdered()) {
            $this->renderError('Só é possível alterar os acompanhamentos de pedidos encomendados');
            return;
        }

        $orderSideDish = OrderSideDish::findBy([
            'order_id' => $order->id,
            'side_dish_id' => $request->getParam('side_dish_id'),
        ]);

        if ($orderSideDish === null) {
            $this->renderError('Esse acompanhamento não está no pedido');
            return;
        }

        $orderSideDish->destroy();
        $this->renderJson('order_side_dishes/destroy', compact('orderSideDish'));
    }

    private function renderError(string $message): void
    {
        $this->renderJson('order_side_dishes/error', compact('message'));
    }
}
