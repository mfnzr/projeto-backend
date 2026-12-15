<?php

namespace Tests\Acceptance\Orders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderSideDish;
use App\Models\Product;
use App\Models\Production;
use App\Models\SideDish;
use PHPUnit\Framework\Assert;
use Tests\Acceptance\BaseAcceptanceCest;
use Tests\Support\AcceptanceTester;

class OrderSideDishesCest extends BaseAcceptanceCest
{
    private Order $order;
    private SideDish $farofa;

    public function _before(AcceptanceTester $page): void
    {
        parent::_before($page);

        $customer = new Customer(['name' => 'Maria', 'phone' => '42999990000']);
        $customer->save();

        $product = new Product(['name' => 'Frango assado']);
        $product->save();

        $production = new Production([
            'product_id' => $product->id,
            'production_date' => date('Y-m-d'),
            'quantity' => '20',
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

        $this->farofa = new SideDish(['name' => 'Farofa', 'price' => '8.00']);
        $this->farofa->save();
    }

    private function addFarofa(): void
    {
        $orderSideDish = new OrderSideDish([
            'order_id' => $this->order->id,
            'side_dish_id' => $this->farofa->id,
            'quantity' => 2
        ]);
        $orderSideDish->save();
    }

    public function attendantAddsSideDishWithAjax(AcceptanceTester $page): void
    {
        $page->login('fulano@example.com', '123456');
        $page->amOnPage('/orders/' . $this->order->id);
        $page->see('Nenhum acompanhamento.');

        // marca a página: se ela recarregar, a marca some
        $page->executeJS('window.semRecarregar = true;');

        $page->selectOption('#side_dish_select', 'Farofa');
        $page->fillField('#side_dish_quantity', '2');
        $page->click('Adicionar');

        $page->waitForText('2x Farofa - R$ 8,00', 5, '#side_dish_list');
        $page->dontSee('Nenhum acompanhamento.');
        Assert::assertTrue($page->executeJS('return window.semRecarregar === true;'));
        Assert::assertCount(1, OrderSideDish::all());
        Assert::assertEquals(2, OrderSideDish::all()[0]->quantity);

        // o item criado pelo JavaScript também pode ter a quantidade alterada
        $page->fillField('#side_dish_' . $this->farofa->id . ' .quantity-input', '5');
        $page->click('#side_dish_' . $this->farofa->id . ' .update-side-dish');
        $page->waitForText('5x Farofa - R$ 8,00', 5, '#side_dish_list');
        Assert::assertEquals(5, OrderSideDish::all()[0]->quantity);
    }

    public function attendantChangesQuantityWithAjax(AcceptanceTester $page): void
    {
        $this->addFarofa();

        $page->login('fulano@example.com', '123456');
        $page->amOnPage('/orders/' . $this->order->id);
        $page->see('2x Farofa - R$ 8,00', '#side_dish_list');
        $page->executeJS('window.semRecarregar = true;');

        $page->fillField('#side_dish_' . $this->farofa->id . ' .quantity-input', '4');
        $page->click('#side_dish_' . $this->farofa->id . ' .update-side-dish');

        $page->waitForText('4x Farofa - R$ 8,00', 5, '#side_dish_list');
        Assert::assertTrue($page->executeJS('return window.semRecarregar === true;'));
        Assert::assertEquals(4, OrderSideDish::all()[0]->quantity);

        // abre o pedido de novo para conferir que ficou salvo no banco
        $page->amOnPage('/orders/' . $this->order->id);
        $page->see('4x Farofa - R$ 8,00', '#side_dish_list');
    }

    public function attendantCannotSaveInvalidQuantity(AcceptanceTester $page): void
    {
        $this->addFarofa();

        $page->login('fulano@example.com', '123456');
        $page->amOnPage('/orders/' . $this->order->id);

        $page->fillField('#side_dish_' . $this->farofa->id . ' .quantity-input', '0');
        $page->click('#side_dish_' . $this->farofa->id . ' .update-side-dish');

        $page->waitForText('A quantidade deve ser um número inteiro maior que zero!', 5, '#side_dish_message');
        $page->see('2x Farofa - R$ 8,00', '#side_dish_list');
        Assert::assertEquals(2, OrderSideDish::all()[0]->quantity);
    }

    public function attendantCannotChangeQuantityOfCancelledOrder(AcceptanceTester $page): void
    {
        $this->addFarofa();
        $this->order->update(['status' => 'cancelled']);

        $page->login('fulano@example.com', '123456');
        $page->amOnPage('/orders/' . $this->order->id);

        $page->see('2x Farofa - R$ 8,00', '#side_dish_list');
        $page->dontSeeElement('.quantity-input');
        $page->dontSeeElement('.update-side-dish');
    }

    public function attendantSeesSideDishesOfTheOrder(AcceptanceTester $page): void
    {
        $this->addFarofa();

        $page->login('fulano@example.com', '123456');
        $page->amOnPage('/orders/' . $this->order->id);
        $page->see('2x Farofa - R$ 8,00', '#side_dish_list');

        $page->amOnPage('/orders');
        $page->see('2x Farofa', 'tbody');
    }

    public function attendantRemovesSideDishWithAjax(AcceptanceTester $page): void
    {
        $this->addFarofa();

        $page->login('fulano@example.com', '123456');
        $page->amOnPage('/orders/' . $this->order->id);
        $page->executeJS('window.semRecarregar = true;');

        $page->click('#side_dish_' . $this->farofa->id . ' .remove-side-dish');

        $page->waitForElementNotVisible('#side_dish_' . $this->farofa->id, 5);
        $page->see('Nenhum acompanhamento.');
        Assert::assertTrue($page->executeJS('return window.semRecarregar === true;'));
        Assert::assertCount(0, OrderSideDish::all());
    }

    public function attendantCannotAddTheSameSideDishTwice(AcceptanceTester $page): void
    {
        $this->addFarofa();

        $page->login('fulano@example.com', '123456');
        $page->amOnPage('/orders/' . $this->order->id);

        $page->selectOption('#side_dish_select', 'Farofa');
        $page->click('Adicionar');

        $page->waitForText(
            'Não foi possível adicionar: use uma quantidade inteira maior que zero'
            . ' e um acompanhamento que ainda não está no pedido',
            5,
            '#side_dish_message'
        );        
        Assert::assertCount(1, OrderSideDish::all());
    }

    public function adminCannotDeleteSideDishUsedInOrders(AcceptanceTester $page): void
    {
        $this->addFarofa();

        $page->login('admin@example.com', '123456');
        $page->amOnPage('/admin/side-dishes');

        $page->click('button[title="Excluir"]');
        $page->acceptPopup();

        $page->see('Não é possível excluir um acompanhamento que está em pedidos');
        $page->see('Farofa');
        Assert::assertCount(1, SideDish::all());
    }
}
