@extends('layouts.main')
@section('title', __('info.affiliates_1'))
@section('meta_description', __('meta.affiliatespage'))
@section('meta_keywords', __('info.affiliates_2'))

@section('content')
  <!-- Page Content -->
   <div class="container">
     <div id="affiliates">
     <!-- Page Heading -->
     <h1 class="text-center">{{ __('info.affiliates_1') }}</h1>
     <div class="divider"></div>
     <br>
     <!-- Project One -->
     <div class="row">
      @include('information.sidebar')
       <div class="col-xs-10">

        </div>

       </div>

     </div>
     <!-- /.row -->


   </div>
   <!-- /.container -->
</div>
<br>
@endsection
