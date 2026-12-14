<?php

namespace o;

class S_Prefix extends Symbol {

    var $type = SymbolType::PREFIX;

    function asLeft($p) {
        $p->next();
        $this->space('*!x');
        $limit = 70;
        if ($this->token[TOKEN_VALUE] == '!') {
            $limit = 60;
        }
        else if ($this->token[TOKEN_VALUE] == '+~') {
            $limit = 62;
        }
        $this->addKids([$p->parseExpression($limit)]);
        return $this;
    }
}
