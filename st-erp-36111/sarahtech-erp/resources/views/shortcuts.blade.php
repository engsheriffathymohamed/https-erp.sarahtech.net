@php
// Keep shortcuts in sync with the links already permitted in the sidebar.
$launch = $write && ($page==='dashboard'||($page==='new'&&!in_array($type,['return','void'])));
$related = match($page){
    'dashboard','documents','inventory','accounts','cash','dues'=>['documents','inventory','accounts','cash','dues'],
    'journal','trial','ledger','chart','centers'=>['journal','ledger','trial','chart','centers'],
    'admin','owner','overview','settings','history'=>['overview','admin','settings','history','owner'],
    default=>[]
};
$links = [];
if($launch){
    foreach(['sale'=>'sales','purchase'=>'purchases','receipt'=>'receipt','payment'=>'payment','stock'=>'inventory','expense'=>'cash'] as $kindKey=>$iconKey){
        if(isset($types[$kindKey]))$links[]=[$base.'/new?type='.$kindKey,$types[$kindKey],$iconKey,$page==='new'&&$type===$kindKey];
    }
}else{
    foreach($related as $targetPage){
        if(!isset($visiblePages[$targetPage]))continue;
        $keys=match($targetPage){
            'inventory'=>['from','to'],
            'documents','accounts','cash','dues','journal'=>['from','to','currency'],
            'ledger','trial'=>['from','to','currency','center'],
            'chart'=>['to','currency'],
            'centers'=>['from','to','currency'],
            default=>[]
        };
        $query=http_build_query(array_filter(request()->only($keys),fn($v)=>is_string($v)&&$v!==''));
        $links[]=[$base.'/'.$targetPage.($query?'?'.$query:''),$visiblePages[$targetPage],$targetPage,$page===$targetPage];
    }
}
$quickIcons=$icons+[
    'receipt'=>'M4 4h16v16H4z M12 7v10m-4-4 4 4 4-4',
    'payment'=>'M4 4h16v16H4z M12 17V7m-4 4 4-4 4 4'
];
@endphp
@if(count($links)>1)
<nav class="quick-links {{$launch?'launch':'related'}}" aria-label="{{$launch?'تسجيل مستند':'شاشات ذات صلة'}}">
@foreach($links as [$href,$caption,$glyph,$current])
<a href="{{$href}}" @if($current)aria-current="page"@endif>
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{$quickIcons[$glyph]}}"/></svg>
<span>{{$caption}}</span></a>
@endforeach
</nav>
@endif