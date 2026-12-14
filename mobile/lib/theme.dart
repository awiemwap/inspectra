import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'l10n.dart';

class Corporate {
  static const navy = Color(0xff07316b);
  static const blue = Color(0xff0755b3);
  static const royal = Color(0xff1266d3);
  static const ink = Color(0xff142741);
  static const muted = Color(0xff5c6d85);
  static const background = Color(0xfff1f5fa);
  static const line = Color(0xffdce5f1);
  static const pale = Color(0xffe7f0fc);
  static const green = Color(0xff147747);
  static const amber = Color(0xff9b5800);
  static const red = Color(0xffb32634);
  static const gradient = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [navy, blue],
  );
}

ThemeData corporateTheme() {
  final scheme = ColorScheme.fromSeed(seedColor: Corporate.blue).copyWith(
    primary: Corporate.blue,
    onPrimary: Colors.white,
    secondary: Corporate.royal,
    surface: Colors.white,
    onSurface: Corporate.ink,
    error: Corporate.red,
  );
  final base = ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    scaffoldBackgroundColor: Corporate.background,
  );
  final outline = OutlineInputBorder(
    borderRadius: BorderRadius.circular(13),
    borderSide: const BorderSide(color: Corporate.line),
  );
  return base.copyWith(
    textTheme: base.textTheme.apply(
      bodyColor: Corporate.ink,
      displayColor: Corporate.ink,
    ),
    appBarTheme: const AppBarTheme(
      backgroundColor: Corporate.navy,
      foregroundColor: Colors.white,
      surfaceTintColor: Colors.transparent,
      centerTitle: false,
      elevation: 0,
      scrolledUnderElevation: 0,
      systemOverlayStyle: SystemUiOverlayStyle.light,
      titleTextStyle: TextStyle(
        fontSize: 18,
        fontWeight: FontWeight.w700,
        color: Colors.white,
      ),
    ),
    cardTheme: CardThemeData(
      color: Colors.white,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 10),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: Corporate.line),
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      prefixIconColor: Corporate.blue,
      labelStyle: const TextStyle(color: Corporate.muted),
      border: outline,
      enabledBorder: outline,
      focusedBorder: outline.copyWith(
        borderSide: const BorderSide(color: Corporate.blue, width: 1.8),
      ),
      contentPadding: const EdgeInsets.symmetric(vertical: 15, horizontal: 14),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: Corporate.blue,
        foregroundColor: Colors.white,
        textStyle: const TextStyle(fontWeight: FontWeight.w700),
        minimumSize: const Size(0, 48),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: Corporate.blue,
        minimumSize: const Size(0, 46),
        side: const BorderSide(color: Corporate.line),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ),
    ),
    navigationBarTheme: NavigationBarThemeData(
      backgroundColor: Colors.white,
      indicatorColor: Corporate.pale,
      elevation: 0,
      height: 74,
      labelTextStyle: WidgetStateProperty.resolveWith(
        (s) => TextStyle(
          fontSize: 11,
          fontWeight: s.contains(WidgetState.selected)
              ? FontWeight.w700
              : FontWeight.w500,
          color: s.contains(WidgetState.selected)
              ? Corporate.blue
              : Corporate.muted,
        ),
      ),
      iconTheme: WidgetStateProperty.resolveWith(
        (s) => IconThemeData(
          color: s.contains(WidgetState.selected)
              ? Corporate.blue
              : Corporate.muted,
          size: 24,
        ),
      ),
    ),
    chipTheme: base.chipTheme.copyWith(
      backgroundColor: Colors.white,
      selectedColor: Corporate.pale,
      side: const BorderSide(color: Corporate.line),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
    ),
    progressIndicatorTheme: const ProgressIndicatorThemeData(
      color: Corporate.royal,
      linearTrackColor: Corporate.pale,
    ),
    dividerTheme: const DividerThemeData(
      color: Corporate.line,
      space: 1,
      thickness: 1,
    ),
  );
}

class BrandMark extends StatelessWidget {
  final double size;
  final bool inverse;
  const BrandMark({super.key, this.size = 50, this.inverse = false});
  @override
  Widget build(BuildContext context) => Container(
    width: size,
    height: size,
    decoration: BoxDecoration(
      color: inverse ? Colors.white : Corporate.blue,
      borderRadius: BorderRadius.circular(size * .27),
    ),
    child: Icon(
      Icons.verified_user_outlined,
      color: inverse ? Corporate.navy : Colors.white,
      size: size * .6,
    ),
  );
}

class IconTile extends StatelessWidget {
  final IconData icon;
  final Color color;
  final double size;
  const IconTile(
    this.icon, {
    super.key,
    this.color = Corporate.blue,
    this.size = 44,
  });
  @override
  Widget build(BuildContext context) => Container(
    width: size,
    height: size,
    decoration: BoxDecoration(
      color: color.withAlpha(21),
      borderRadius: BorderRadius.circular(size * .25),
    ),
    child: Icon(icon, color: color, size: size * .53),
  );
}

class BluePanel extends StatelessWidget {
  final Widget child;
  final EdgeInsets padding;
  const BluePanel({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(20),
  });
  @override
  Widget build(BuildContext context) => ClipRRect(
    borderRadius: BorderRadius.circular(20),
    child: DecoratedBox(
      decoration: const BoxDecoration(gradient: Corporate.gradient),
      child: Stack(
        children: [
          const Positioned(right: -38, top: -54, child: _Circle(size: 146)),
          const Positioned(right: -64, bottom: -88, child: _Circle(size: 210)),
          Padding(padding: padding, child: child),
        ],
      ),
    ),
  );
}

class _Circle extends StatelessWidget {
  final double size;
  const _Circle({required this.size});
  @override
  Widget build(BuildContext context) => IgnorePointer(
    child: Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        border: Border.all(color: Colors.white.withAlpha(28), width: 24),
      ),
    ),
  );
}

Color statusColor(String s) => switch (s) {
  'completed' || 'approved' || 'resolved' || 'pass' || 'yes' => Corporate.green,
  'pending' || 'medium' || 'in_progress' || 'warning' => Corporate.amber,
  'critical' || 'high' || 'fail' || 'cancelled' || 'rejected' => Corporate.red,
  _ => Corporate.blue,
};

class StatusPill extends StatelessWidget {
  final String label;
  final Color color;
  final IconData? icon;
  const StatusPill(
    this.label, {
    super.key,
    this.color = Corporate.blue,
    this.icon,
  });
  factory StatusPill.code(BuildContext context, String status) =>
      StatusPill(statusText(context, status), color: statusColor(status));
  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
    decoration: BoxDecoration(
      color: color.withAlpha(23),
      borderRadius: BorderRadius.circular(30),
    ),
    child: Wrap(
      spacing: 5,
      crossAxisAlignment: WrapCrossAlignment.center,
      children: [
        if (icon != null) Icon(icon, size: 14, color: color),
        Text(
          label,
          style: TextStyle(
            color: color,
            fontSize: 12,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    ),
  );
}

class SectionTitle extends StatelessWidget {
  final String title;
  final String? subtitle;
  const SectionTitle(this.title, {super.key, this.subtitle});
  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 16, bottom: 10),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          title,
          style: const TextStyle(
            fontSize: 19,
            fontWeight: FontWeight.w800,
            color: Corporate.ink,
          ),
        ),
        if (subtitle != null)
          Padding(
            padding: const EdgeInsets.only(top: 3),
            child: Text(
              subtitle!,
              style: const TextStyle(color: Corporate.muted, fontSize: 12),
            ),
          ),
      ],
    ),
  );
}

class ActionTile extends StatelessWidget {
  final IconData icon;
  final String label;
  final VoidCallback? onTap;
  final Color color;
  const ActionTile({
    super.key,
    required this.icon,
    required this.label,
    required this.onTap,
    this.color = Corporate.blue,
  });
  @override
  Widget build(BuildContext context) => Material(
    color: Colors.white,
    shape: RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(15),
      side: const BorderSide(color: Corporate.line),
    ),
    clipBehavior: Clip.antiAlias,
    child: InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            IconTile(icon, color: color, size: 46),
            const SizedBox(height: 8),
            Text(
              label,
              textAlign: TextAlign.center,
              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
            ),
          ],
        ),
      ),
    ),
  );
}

class ErrorNotice extends StatelessWidget {
  final String text;
  final String? code;
  const ErrorNotice(this.text, {super.key, this.code});
  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(14),
    decoration: BoxDecoration(
      color: const Color(0xffffeff0),
      borderRadius: BorderRadius.circular(14),
      border: Border.all(color: const Color(0xfff2c9cd)),
    ),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Icon(Icons.error_outline, color: Corporate.red),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                text,
                style: const TextStyle(
                  color: Corporate.red,
                  fontWeight: FontWeight.w600,
                ),
              ),
              if (code != null)
                Padding(
                  padding: const EdgeInsets.only(top: 5),
                  child: SelectableText(
                    code!,
                    style: const TextStyle(
                      fontSize: 11,
                      color: Corporate.muted,
                    ),
                  ),
                ),
            ],
          ),
        ),
      ],
    ),
  );
}
