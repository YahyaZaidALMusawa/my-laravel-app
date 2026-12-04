<?php

namespace BLL\Enums;

enum TransportMode: string
{
    case LAND = 'LAND';
    case AIR = 'AIR';
    case MULTIMODAL = 'MULTIMODAL';

    public function labelAr(): string
    {
        return match ($this) {
            self::LAND => 'نقل بري (حافلات)',
            self::AIR => 'طيران (HITIT/CRANE)',
            self::MULTIMODAL => 'متعدد الوسائط',
        };
    }
}
