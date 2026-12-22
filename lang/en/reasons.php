<?php

declare(strict_types=1);

// 02 §8. Parameters: :exercise, :weight, :rep_min, :rep_max, :days
return [
    'weight_up' => ':exercise goes up to :weight kg because every set reached :rep_max reps.',
    'reps_up' => ':exercise: weight stays at :weight kg. Try adding 1 rep next set.',
    'reps_up_bodyweight' => ':exercise: try adding a few reps next session.',
    'below_range' => ':exercise: some sets fell below :rep_min reps. Keeping the weight the same for now.',
    'reset' => ':exercise felt heavy two sessions in a row. Weight drops to :weight kg so you can climb back up cleanly.',
    'phase1_hold' => ':exercise: target hit! In the early weeks we focus on technique first; the weight goes up once every set feels light.',
    'gap_small' => 'Welcome back. Today\'s weights are a little lighter so your body can readjust.',
    'gap_large' => 'Great to have you back! We\'ll start lighter today and build up again step by step.',
    'effort_hold' => ':exercise: the last set felt very hard. Target stays the same for one session.',
    'stall_reset' => ':exercise has not moved in 3 sessions. Weight drops to :weight kg so you can progress again.',
    'too_heavy' => ':exercise: the first set felt very hard twice. Weight drops to :weight kg.',
    'technique_hold' => ':exercise: let\'s clean up the technique first. Check the guide before your next session.',
    'bodyweight_upgrade' => ':exercise feels easy now. A tougher variation is available.',
    'not_evaluated' => '',
    'known_weight' => ':exercise starts at :weight kg, from the set you already know.',
    'carried_over' => ':exercise starts at :weight kg, your last working weight.',
    'summary_free' => 'Custom workout done! Sets and records are saved to your history.',
    'summary_title' => [
        1 => 'Workout done! You are building a strong foundation.',
        2 => 'Workout done! Consistency is what drives progress.',
        3 => 'Workout done! Look how far you have come.',
        4 => 'Workout done! Look how far you have come.',
    ],
    'doms_tip' => 'Soreness 1–3 days after training is normal, especially in the first weeks. It usually fades after a few sessions.',
];
