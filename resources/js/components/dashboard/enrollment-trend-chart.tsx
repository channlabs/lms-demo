import { useState } from 'react';
import { Area, AreaChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import { EmptyState } from '@/components/lms/empty-state';
import {
    Card,
    CardAction,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { ChartConfig } from '@/components/ui/chart';
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { formatDay } from '@/lib/format';
import type { TeachingDashboard } from '@/types';

const ranges = [
    { value: '7', label: '7 hari' },
    { value: '30', label: '30 hari' },
    { value: '90', label: '90 hari' },
];

const chartConfig = {
    enrollments: { label: 'Pendaftaran', color: 'var(--chart-3)' },
} satisfies ChartConfig;

export function EnrollmentTrendChart({
    trend,
}: {
    trend: TeachingDashboard['enrollment_trend'];
}) {
    const [range, setRange] = useState('30');
    const data = trend.slice(-Number(range));
    const total = data.reduce((sum, day) => sum + day.enrollments, 0);

    return (
        <Card>
            <CardHeader>
                <CardTitle>Pendaftaran baru</CardTitle>
                <CardDescription>
                    {total} pendaftaran dalam {range} hari terakhir
                </CardDescription>
                <CardAction>
                    <ToggleGroup
                        variant="outline"
                        size="sm"
                        value={[range]}
                        onValueChange={(values) => {
                            if (values[0]) {
                                setRange(values[0]);
                            }
                        }}
                        aria-label="Rentang waktu"
                    >
                        {ranges.map((option) => (
                            <ToggleGroupItem
                                key={option.value}
                                value={option.value}
                            >
                                {option.label}
                            </ToggleGroupItem>
                        ))}
                    </ToggleGroup>
                </CardAction>
            </CardHeader>
            <CardContent>
                {total === 0 ? (
                    <EmptyState
                        title="Tidak ada pendaftaran pada periode ini"
                        description="Peserta baru akan muncul di sini saat mereka mendaftar."
                        className="h-[260px]"
                    />
                ) : (
                    <ChartContainer
                        config={chartConfig}
                        className="aspect-auto h-[260px] w-full"
                    >
                        <AreaChart
                            data={data}
                            margin={{ left: -20, right: 8, top: 8 }}
                        >
                            <defs>
                                <linearGradient
                                    id="fillEnrollments"
                                    x1="0"
                                    y1="0"
                                    x2="0"
                                    y2="1"
                                >
                                    <stop
                                        offset="5%"
                                        stopColor="var(--color-enrollments)"
                                        stopOpacity={0.3}
                                    />
                                    <stop
                                        offset="95%"
                                        stopColor="var(--color-enrollments)"
                                        stopOpacity={0.02}
                                    />
                                </linearGradient>
                            </defs>
                            <CartesianGrid vertical={false} />
                            <XAxis
                                dataKey="date"
                                tickLine={false}
                                axisLine={false}
                                tickMargin={8}
                                minTickGap={32}
                                tickFormatter={formatDay}
                            />
                            <YAxis
                                tickLine={false}
                                axisLine={false}
                                tickMargin={8}
                                allowDecimals={false}
                            />
                            <ChartTooltip
                                content={
                                    <ChartTooltipContent
                                        indicator="line"
                                        labelFormatter={(value) =>
                                            formatDay(String(value))
                                        }
                                    />
                                }
                            />
                            <Area
                                dataKey="enrollments"
                                type="monotone"
                                fill="url(#fillEnrollments)"
                                stroke="var(--color-enrollments)"
                                strokeWidth={2}
                            />
                        </AreaChart>
                    </ChartContainer>
                )}
            </CardContent>
        </Card>
    );
}
