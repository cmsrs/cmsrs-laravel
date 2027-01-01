@extends('layouts.default')
@section('content')

  <h1 class="mb-4 mt-3">{{$h1_title}}</h1>

  <div id="app">

  @if ( $page->type  === 'cms')

      @if( $images)
        @foreach($images as $image)
            <x-show-image :image="$image" :lang="$lang"  class="m-3"/>
        @endforeach
      @endif

      <div class="mt-2">{!! $content !!}</div>

  @elseif($page->type  === 'gallery')

    @if( $page->images)
      <span v-for="image in images"  v-bind:key="image.id">    
            <img  @click="clickImg(image.id, image.org, image.altlang)" class="m-3 myImgs" :src="image.medium" :alt="image.altlang"  />
      </span>
    @endif

  @elseif($page->type  === 'contact')

  <div class="container">
    <div class="row">

      <div class="{{ !empty($companyData) ? 'col-xl-9' : 'col' }}">

        <div v-if="messageInfo"  class="alert alert-success" role="alert">
          @{{ messageInfo }}
        </div>
        <form>
          <div class="form-group mt-3">
            <label for="email">{{ __('Email address') }}</label>
            <input type="text" class="form-control" id="email" v-model="email"  @click="clearMessageInfo()">
            <div  v-if="emailErr"  class="invalid-feedback" style="display:block">
              @{{ emailErr }}
            </div>        
          </div>
          <div class="form-group mt-3">
            <label for="message">{{ __('Message') }}</label>
            <textarea class="form-control" id="message" rows="10" v-model="message"  @click="clearMessageInfo()"></textarea>
            <div  v-if="messageErr"  class="invalid-feedback" style="display:block">
              @{{ messageErr }}
            </div>        
          </div>
          <button type="submit" class="btn btn-primary mt-3" v-on:click="contact( $event )">{{ __('Submit') }}</button>
        </form>

      </div><!-- col -->

      @if( !empty($companyData ) )
      <div class="col-xl-3">
        <div class="mt-3">
          {!! $companyData !!}
        </div>
      </div>
      @endif

    </div>
  </div>

  @endif

  </div> <!-- div app -->  
    
@stop