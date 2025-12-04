<?php

namespace App\Support;

class TerminalRules
{
    public const PROHIBIDOS = [
        'rmdir',
        'mv',
        'dd',
        'chmod',
        'chown',
        'curl',
        'wget',
        'scp',
        'rsync',
        'ssh',
        'kill',
        'killall',
        'pkill',
        'sudo',
        'su',
        'reboot',
        'shutdown',
        'halt',
        'cat'
    ];

    public const NO_SOPORTADOS = [
        'nano',
        'vi',
        'vim',
        'top',
        'htop',
        'less',
        'more',
        'man',
        'tail',
        'head'
    ];
}
