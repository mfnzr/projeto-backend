<?php

namespace Tests\Integration\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderSideDish;
use App\Models\Product;
use App\Models\Production;
use App\Models\SideDish;
use App\Models\User;

class OrderSideDishNotesTest extends ControllerTestCase
{
    private Order $order;
    private Order $otherOrder;
    private SideDish $sideDish;

    public function setUp(): void
    {
        parent::setUp();

        $attendant = new User([
            'name' => 'Fulano',
            'email' => 'fulano@example.com',
            'password' => '123456',
            'password_confirmation' => '123456',
            'role' => 'attendant'
        ]);
        $attendant->save();
        $_SESSION['user']['id'] = $attendant->id;

        $customer = new Customer(['name' => 'Maria', 'phone' => '42999990000']);
        $customer->save();

        $product = new Product(['name' => 'Frango assado']);
        $product->save();

        $production = new Production([
            'product_id' => $product->id,
            'production_date' => date('Y-m-d'),
            'quantity' => '10',
            'price_per_kg' => '45.90'
        ]);
        $production->save();

        $this->order = new Order([
            'customer_id' => $customer->id,
            'status' => 'ordered',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $this->order->setQuantities([$product->id => 2]);
        $this->order->save();

        $this->sideDish = new SideDish(['name' => 'Farofa', 'price' => '8.00']);
        $this->sideDish->save();

        $this->otherOrder = new Order([
            'customer_id' => $customer->id,
            'status' => 'ordered',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $this->otherOrder->setQuantities([$product->id => 1]);
        $this->otherOrder->save();

        $this->addSideDish($this->order);
        $this->addSideDish($this->otherOrder);
    }

    private function addSideDish(Order $order): void
    {
        $orderSideDish = new OrderSideDish([
            'order_id' => $order->id,
            'side_dish_id' => $this->sideDish->id
        ]);
        $orderSideDish->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function updateNote(Order $order, mixed $note): array
    {
        $response = $this->put(
            action: 'update',
            controllerName: 'App\\Controllers\\OrderSideDishesController',
            params: ['order_id' => $order->id, 'side_dish_id' => $this->sideDish->id, 'note' => $note]
        );

        return json_decode($response, true);
    }

    private function savedNote(Order $order): ?string
    {
        return OrderSideDish::findBy(['order_id' => $order->id, 'side_dish_id' => $this->sideDish->id])->note;
    }

    public function test_update_should_add_edit_and_remove_the_note(): void
    {
        $json = $this->updateNote($this->order, '  Sem cebola  ');
        $this->assertEquals('Sem cebola', $json['note']);
        $this->assertEquals('Sem cebola', $this->savedNote($this->order));

        $this->updateNote($this->order, 'Pouco sal');
        $this->assertEquals('Pouco sal', $this->savedNote($this->order));

        $this->updateNote($this->order, '');
        $this->assertNull($this->savedNote($this->order));
    }

    public function test_update_should_accept_200_characters_and_reject_201(): void
    {
        $note = str_repeat('a', 200);
        $this->updateNote($this->order, $note);

        $json = $this->updateNote($this->order, $note . 'a');

        $this->assertEquals('Não foi possível salvar: a observação deve ter no máximo 200 caracteres!', $json['error']);
        $this->assertEquals($note, $this->savedNote($this->order));
    }

    public function test_update_should_count_a_line_break_as_one_character(): void
    {
        $this->updateNote($this->order, str_repeat('a', 100) . "\r\n" . str_repeat('b', 99));

        $this->assertEquals(200, mb_strlen((string) $this->savedNote($this->order)));
    }

    public function test_update_should_reject_a_value_that_is_not_text(): void
    {
        $json = $this->updateNote($this->order, ['a', 'b']);

        $this->assertEquals('Não foi possível salvar: a observação deve ser um texto!', $json['error']);
        $this->assertNull($this->savedNote($this->order));
    }

    public function test_update_should_return_error_when_order_does_not_exist(): void
    {
        $response = $this->put(
            action: 'update',
            controllerName: 'App\\Controllers\\OrderSideDishesController',
            params: ['order_id' => 999, 'side_dish_id' => $this->sideDish->id, 'note' => 'Sem cebola']
        );

        $json = json_decode($response, true);

        $this->assertEquals('Pedido não encontrado', $json['error']);
    }

    public function test_update_should_not_change_finished_orders(): void
    {
        $this->updateNote($this->order, 'Original');

        foreach (['picked_up', 'cancelled'] as $status) {
            $this->order->update(['status' => $status]);

            $json = $this->updateNote($this->order, 'Alterada');

            $this->assertEquals('Só é possível alterar os acompanhamentos de pedidos encomendados', $json['error']);
            $this->assertEquals('Original', $this->savedNote($this->order));
        }
    }

    public function test_notes_of_different_orders_should_be_independent(): void
    {
        $this->updateNote($this->order, 'Sem cebola');
        $this->updateNote($this->otherOrder, 'Bem torrada');
        $this->updateNote($this->order, '');

        $this->assertNull($this->savedNote($this->order));
        $this->assertEquals('Bem torrada', $this->savedNote($this->otherOrder));
    }

    public function test_show_order_should_display_the_note(): void
    {
        $this->updateNote($this->order, 'Sem cebola');
        $this->order->update(['status' => 'picked_up']);

        $response = $this->get(
            action: 'show',
            controllerName: 'App\\Controllers\\OrdersController',
            params: ['id' => $this->order->id]
        );

        $this->assertStringContainsString('Observação: Sem cebola', $response);
    }
}
