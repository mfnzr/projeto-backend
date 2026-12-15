<?php

namespace App\Models;

use Lib\Validations;
use Core\Database\ActiveRecord\BelongsTo;
use Core\Database\ActiveRecord\Model;

/**
 * @property int $id
 * @property int $order_id
 * @property int $side_dish_id
 * @property mixed $note
 * @property Order $order
 * @property SideDish $sideDish
 */
class OrderSideDish extends Model
{
    protected static string $table = 'order_side_dishes';
    protected static array $columns = ['order_id', 'side_dish_id', 'note'];

    public function validates(): void
    {
        if (Validations::notEmpty('order_id', $this)) {
            if (Order::findById((int) $this->order_id) === null) {
                $this->addError('order_id', 'pedido não encontrado!');
            }
        }

        if (Validations::notEmpty('side_dish_id', $this)) {
            if (SideDish::findById((int) $this->side_dish_id) === null) {
                $this->addError('side_dish_id', 'acompanhamento não encontrado!');
            }
        }

        $conditions = ['order_id' => $this->order_id, 'side_dish_id' => $this->side_dish_id];
        if ($this->newRecord() && !$this->hasErrors() && self::exists($conditions)) {
            $this->addError('side_dish_id', 'esse acompanhamento já está no pedido!');
        }

        if ($this->note !== null) {
            if (!is_string($this->note)) {
                $this->addError('note', 'a observação deve ser um texto!');
            } elseif (mb_strlen($this->note) > 200) {
                $this->addError('note', 'a observação deve ter no máximo 200 caracteres!');
            }
        }
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function sideDish(): BelongsTo
    {
        return $this->belongsTo(SideDish::class, 'side_dish_id');
    }
}
