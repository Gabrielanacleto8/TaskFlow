<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Violação de uma regra de negócio. A mensagem é segura para ser exibida ao usuário.
 */
class RegraDeNegocioException extends RuntimeException {}
