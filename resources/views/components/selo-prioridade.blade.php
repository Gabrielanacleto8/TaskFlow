@props(['prioridade'])

<span {{ $attributes->class('selo '.$prioridade->classesVisuais()) }}>{{ $prioridade->rotulo() }}</span>
