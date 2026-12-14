<?php

namespace o;

class S_InfixSticky extends Symbol {

    var $bindingPower = 80;
    var $type = SymbolType::INFIX;
    var $rightAssoc = false;

    function asInner($p, $left) {

        $infixValue = $p->symbol->getValue();

        if ($infixValue == '=>') {
            $p->error('Invalid operator: `=>`  Try: `>=` (greater or equal)');
        }

        $this->space(' + ', 'infix');
        $p->next();

        if ($p->symbol->isNewline()) {
            $v = $p->symbol->getValue();
            $p->error("Unexpected newline.  Try: Put `$infixValue` on next line to continue statement.");
        }

        $rightBp = $this->rightAssoc ? $this->bindingPower - 1 : $this->bindingPower;
        $right = $p->parseExpression($rightBp);
        if (!$right) {
            $p->error('Missing right operand.');
        }

        $this->addKids([$left, $right]);

        return $this;
    }
}

// ~
class S_Concat extends S_InfixSticky {
    var $bindingPower = 50;
    var $type = SymbolType::OPERATOR;
}

// +, -, etc.
class S_Add extends S_InfixSticky {
    var $bindingPower = 54;

    // Unary + and -
    function asLeft($p) {
        $this->space('*!x');
        $p->next();
        $this->updateType(SymbolType::PREFIX);
        $this->addKids([$p->parseExpression(62)]);
        return $this;
    }
}

// *, /, etc.
class S_Multiply extends S_InfixSticky {
    var $bindingPower = 56;
}

// **, right associative, tighter than unary operators.
class S_Power extends S_InfixSticky {
    var $bindingPower = 64;
    var $rightAssoc = true;
}

