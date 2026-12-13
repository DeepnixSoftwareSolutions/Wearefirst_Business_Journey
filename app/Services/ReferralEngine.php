<?php

namespace App\Services;

use App\Models\Node;

class ReferralEngine
{
    /**
     * Injects a point into the tree and traverses upward to the root.
     * * @param Node $node The parent node where the new student was attached
     * @param string $side 'Left' or 'Right'
     */
    public function injectPoint(Node $node, $side)
    {
        $currentNode = $node;

        // Eager load the user relation to avoid N+1 query problems while traversing
        $currentNode->loadMissing('user');

        while ($currentNode) {
            
            // Only add points if the owner of this node is an Agent or Admin.
            // Students act as passive pass-through nodes and do not accumulate points.
            if ($currentNode->user && $currentNode->user->role !== 'Student') {
                if ($side === 'Left') {
                    $currentNode->increment('left_points');
                } else {
                    $currentNode->increment('right_points');
                }
            }

            // Move up the tree
            $parent = $currentNode->parent;
            if ($parent) {
                // Eager load the parent's user immediately
                $parent->loadMissing('user');
                // The side for the parent is determined by which child the current node is
                $side = $currentNode->position; 
                $currentNode = $parent;
            } else {
                // We reached the root (Company Main Account)
                $currentNode = null;
            }
        }
    }
}