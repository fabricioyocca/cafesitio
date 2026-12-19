"""
Genera y simula la primera escena 3D de MANINA en Blender 4.5 LTS.
Ejecutar: blender --background --python assets/blender/scripts/create_manina_coffee_scene.py
Salida: assets/blender/scenes/manina_coffee_prueba.blend
        assets/blender/renders/fluid_cache/
        assets/blender/renders/coffee_sequence/coffee_*.png
"""

import os

import bpy
from math import cos, radians, sin
from mathutils import Vector


if bpy.app.version < (4, 5, 0):
    raise RuntimeError('Usa Blender 4.5 LTS o posterior para generar la simulacion de liquido.')


OUTPUT_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', 'renders'))
BLEND_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', 'scenes'))
SEQUENCE_DIR = os.path.join(OUTPUT_DIR, 'coffee_sequence')

os.makedirs(BLEND_DIR, exist_ok=True)
os.makedirs(SEQUENCE_DIR, exist_ok=True)


def clear_scene():
    bpy.ops.object.select_all(action='SELECT')
    bpy.ops.object.delete(use_global=False)


def create_material(name, base_color, metallic=0.0, roughness=0.4, transmission=0.0):
    material = bpy.data.materials.new(name=name)
    material.use_nodes = True
    principled = material.node_tree.nodes.get('Principled BSDF')
    principled.inputs['Base Color'].default_value = base_color
    principled.inputs['Metallic'].default_value = metallic
    principled.inputs['Roughness'].default_value = roughness
    principled.inputs['Transmission Weight'].default_value = transmission
    return material


def look_at(obj, target):
    direction = Vector(target) - obj.location
    obj.rotation_euler = direction.to_track_quat('-Z', 'Y').to_euler()


def add_cup():
    bpy.ops.mesh.primitive_cylinder_add(vertices=96, radius=1.15, depth=1.7, location=(0, 0, 0.85))
    outer = bpy.context.object
    outer.name = 'Taza_exterior'

    bpy.ops.mesh.primitive_cylinder_add(vertices=96, radius=0.99, depth=2.0, location=(0, 0, 1.05))
    inner = bpy.context.object
    inner.name = 'Cavidad_taza'

    boolean = outer.modifiers.new(name='Vaciar_taza', type='BOOLEAN')
    boolean.operation = 'DIFFERENCE'
    boolean.object = inner
    bpy.context.view_layer.objects.active = outer
    bpy.ops.object.modifier_apply(modifier=boolean.name)

    bpy.data.objects.remove(inner, do_unlink=True)
    outer.data.materials.append(create_material('Ceramica_manina', (0.82, 0.82, 0.78, 1), 0.0, 0.18))

    bpy.ops.mesh.primitive_torus_add(
        major_segments=96,
        minor_segments=16,
        location=(0, 0, 1.70),
        major_radius=1.07,
        minor_radius=0.075,
    )
    rim = bpy.context.object
    rim.name = 'Borde_taza'
    rim.data.materials.append(create_material('Ceramica_borde', (0.92, 0.92, 0.88, 1), 0.0, 0.12))

    return outer


def add_beans():
    bean_material = create_material('Grano_cafe', (0.105, 0.035, 0.012, 1), 0.0, 0.28)
    positions = [
        (-2.15, 0.2, 2.8), (-1.55, -1.1, 2.2), (1.65, -0.4, 2.5),
        (2.25, 0.75, 3.4), (-0.8, 1.5, 3.8), (0.9, 1.25, 4.2),
        (-2.8, 1.0, 4.6), (2.9, -1.0, 5.0), (0.0, -1.8, 3.5),
    ]

    for index, position in enumerate(positions):
        bpy.ops.mesh.primitive_uv_sphere_add(segments=32, ring_count=16, location=position)
        bean = bpy.context.object
        bean.name = f'Grano_cafe_{index + 1:02d}'
        bean.scale = (0.28, 0.48, 0.58)
        bean.rotation_euler = (radians(18 * index), radians(22 * index), radians(31 * index))
        bean.data.materials.append(bean_material)

        curve_data = bpy.data.curves.new(name=f'Surco_grano_{index + 1:02d}', type='CURVE')
        curve_data.dimensions = '3D'
        curve_data.resolution_u = 12
        spline = curve_data.splines.new('POLY')
        spline.points.add(4)
        groove_points = [(-0.02, -0.36, 0.08), (-0.03, -0.12, 0.12), (0.03, 0.12, 0.12), (0.02, 0.36, 0.08)]
        for point, coordinates in zip(spline.points, groove_points):
            point.co = (*coordinates, 1)
        curve_data.bevel_depth = 0.018
        groove = bpy.data.objects.new(curve_data.name, curve_data)
        bpy.context.collection.objects.link(groove)
        groove.location = position
        groove.rotation_euler = bean.rotation_euler


def add_fluid_setup(cup):
    bpy.ops.mesh.primitive_cube_add(size=1, location=(0, 0, 3.8))
    inflow = bpy.context.object
    inflow.name = 'Entrada_cafe'
    inflow.scale = (0.15, 0.15, 0.45)
    bpy.ops.object.transform_apply(location=False, rotation=False, scale=True)
    inflow_modifier = inflow.modifiers.new(name='Inyeccion_cafe', type='FLUID')
    inflow_modifier.fluid_type = 'FLOW'
    inflow_settings = inflow_modifier.flow_settings
    inflow_settings.flow_type = 'LIQUID'
    inflow_settings.flow_behavior = 'INFLOW'
    inflow_settings.flow_source = 'MESH'
    inflow_settings.use_initial_velocity = True
    inflow_settings.velocity_coord = (0.0, 0.0, -2.5)
    inflow.hide_render = True

    bpy.ops.mesh.primitive_cube_add(size=1, location=(0, 0, 2.5))
    domain = bpy.context.object
    domain.name = 'Dominio_liquido'
    domain.scale = (2.2, 2.2, 2.5)
    bpy.ops.object.transform_apply(location=False, rotation=False, scale=True)

    fluid_modifier = domain.modifiers.new(name='Simulacion_cafe', type='FLUID')
    fluid_modifier.fluid_type = 'DOMAIN'
    fluid_settings = fluid_modifier.domain_settings
    fluid_settings.domain_type = 'LIQUID'
    fluid_settings.resolution_max = 48
    fluid_settings.use_adaptive_domain = True
    fluid_settings.use_mesh = True
    fluid_settings.cache_type = 'MODULAR'
    fluid_settings.cache_directory = os.path.join(OUTPUT_DIR, 'fluid_cache')
    fluid_settings.cache_frame_start = 1
    fluid_settings.cache_frame_end = bpy.context.scene.frame_end
    domain.data.materials.append(create_material('Cafe_liquido', (0.018, 0.006, 0.002, 1), 0.02, 0.10, 0.12))

    cup_effector = cup.modifiers.new(name='Colision_taza', type='FLUID')
    cup_effector.fluid_type = 'EFFECTOR'

    return domain


def add_particles():
    particle_material = create_material('Particulas_cafe', (0.035, 0.012, 0.004, 1), 0.0, 0.18)

    bpy.ops.mesh.primitive_uv_sphere_add(segments=8, ring_count=4, radius=0.018, location=(0, 0, 3.0))
    particle_template = bpy.context.object
    particle_template.name = 'Plantilla_particula_cafe'
    particle_template.data.materials.append(particle_material)

    for index in range(120):
        angle = index * 2.39996
        radius = 0.55 + (index % 18) * 0.11
        height = 2.35 + (index % 27) * 0.11
        particle = particle_template.copy()
        particle.data = particle_template.data
        particle.name = f'Particula_cafe_{index + 1:03d}'
        particle.location = (radius * cos(angle), radius * sin(angle), height)
        particle.scale = (1.0 + (index % 5) * 0.18,) * 3
        bpy.context.collection.objects.link(particle)


def setup_lighting():
    bpy.ops.object.light_add(type='AREA', location=(-3.5, -4.0, 7.0))
    key = bpy.context.object
    key.name = 'Luz_clave'
    key.data.energy = 900
    key.data.color = (1.0, 0.82, 0.62)
    key.data.shape = 'DISK'
    key.data.size = 3.5
    look_at(key, (0, 0, 1.5))

    bpy.ops.object.light_add(type='AREA', location=(4.0, 1.0, 5.0))
    rim_light = bpy.context.object
    rim_light.name = 'Contraluz'
    rim_light.data.energy = 650
    rim_light.data.color = (0.72, 0.82, 1.0)
    rim_light.data.size = 2.0
    look_at(rim_light, (0, 0, 1.8))


def setup_world():
    world = bpy.data.worlds.new('Manina_negro')
    world.use_nodes = True
    background = world.node_tree.nodes.get('Background')
    background.inputs['Color'].default_value = (0.012, 0.012, 0.014, 1)
    background.inputs['Strength'].default_value = 0.18
    bpy.context.scene.world = world


def setup_camera_and_render():
    bpy.ops.object.camera_add(location=(6.8, -8.5, 5.2))
    camera = bpy.context.object
    camera.name = 'Camara_cinematica'
    camera.data.lens = 58
    look_at(camera, (0, 0, 2.2))
    bpy.context.scene.camera = camera

    scene = bpy.context.scene
    scene.render.engine = 'BLENDER_EEVEE_NEXT'
    scene.render.resolution_x = 960
    scene.render.resolution_y = 540
    scene.render.resolution_percentage = 100
    scene.render.image_settings.file_format = 'PNG'
    scene.render.image_settings.color_mode = 'RGBA'
    scene.render.film_transparent = True
    scene.render.filepath = os.path.join(SEQUENCE_DIR, 'coffee_')

    scene.frame_start = 1
    scene.frame_end = 24
    scene.frame_step = 1

    scene.view_settings.look = 'AgX - Medium High Contrast'


def build_scene():
    clear_scene()
    setup_world()
    cup = add_cup()
    add_beans()
    add_particles()
    setup_lighting()
    setup_camera_and_render()
    domain = add_fluid_setup(cup)

    blend_path = os.path.join(BLEND_DIR, 'manina_coffee_prueba.blend')
    bpy.ops.wm.save_as_mainfile(filepath=blend_path)

    bpy.context.view_layer.objects.active = domain
    domain.select_set(True)
    domain_settings = domain.modifiers['Simulacion_cafe'].domain_settings
    bpy.context.scene.frame_set(1)
    bpy.ops.fluid.bake_data()
    if not domain_settings.has_cache_baked_data:
        raise RuntimeError('Blender no completo el bake de datos de la simulacion liquida.')

    bpy.ops.fluid.bake_mesh()
    if not domain_settings.has_cache_baked_mesh:
        raise RuntimeError('Blender no genero la malla visible del liquido.')

    bpy.ops.wm.save_as_mainfile(filepath=blend_path)
    bpy.ops.render.render(animation=True)


build_scene()
