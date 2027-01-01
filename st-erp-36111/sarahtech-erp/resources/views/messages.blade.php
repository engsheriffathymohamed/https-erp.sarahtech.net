@if(session('backup_warning'))<p class="error">{{session('backup_warning')}}</p>@endif
@if(session('ok'))<p role="status" class="notice">{{session('ok')}}</p>@endif
@if($errors->any())<div role="alert" class="error">@foreach($errors->all() as $error)<div>{{$error}}</div>@endforeach</div>@endif