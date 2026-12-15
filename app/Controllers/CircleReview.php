<?php

namespace App\Controllers;

use App\Libraries\CircleReviewMatches;

class CircleReview extends BaseController
{
    public function index(): string
    {
        return view('circles/review', ['matches' => CircleReviewMatches::find()]);
    }
}
