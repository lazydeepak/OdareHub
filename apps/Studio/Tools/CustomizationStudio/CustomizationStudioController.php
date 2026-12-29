<?php

declare(strict_types=1);

namespace Apps\Studio\Tools\CustomizationStudio;

/**
 * Responsibility: Deliberately empty placeholder anchoring the
 * CustomizationStudio tool namespace.
 * Layer: Apps\Studio\Tools\CustomizationStudio (controller namespace).
 * Dependencies: none.
 * Authorization: n/a — the class cannot be instantiated (private
 * constructor) and a repo-wide scan finds zero consumers; Customization
 * Studio HTTP handling lives in its tool controllers/views elsewhere.
 * Key Side Effects: none. Retained as a namespace anchor only; do not
 * grow behavior here without a governed tool-workflow design.
 */
final class CustomizationStudioController
{
    private function __construct()
    {
    }
}
